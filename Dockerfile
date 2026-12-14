# The TLS Certificate Manager's image. Everything secret or about one installation comes in when it runs (see
# .env.example), so the image only holds the code and its dependencies. .dockerignore keeps out the .env file, the
# host's vendor/ and node_modules/ folders, and the compiled JavaScript, which the frontend stage builds afresh.


# Compile the TypeScript (site/ts/) into the JavaScript modules (public/js/) the pages load, which are copied in below.
FROM node:24-trixie-slim AS frontend

# Which period of PIPELINE_CACHE_TTL seconds the image is built in, which the pipeline passes in (see .gitlab-ci.yml).
# Every RUN below uses it, so the build cache is only reused within a period, and each period's first build starts
# afresh, picking up that period's updates.
ARG PIPELINE_CACHE_PERIOD

WORKDIR /build
COPY site/package.json site/package-lock.json site/tsconfig.json ./
RUN npm ci --no-audit --no-fund
COPY site/ts ./ts
RUN npm run build


FROM debian:13

ARG PIPELINE_CACHE_PERIOD

# Only while building, so it isn't left set in the running container.
ARG DEBIAN_FRONTEND=noninteractive

# The Composer release to install, and its SHA-256, from https://getcomposer.org/download/, so a changed download is
# refused. Composer is only used while building, and is removed afterwards.
ARG COMPOSER_VERSION=2.11.4
ARG COMPOSER_SHA256=564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de

# Debian 13 comes with PHP 8.4, so PHP 8.6 comes from Ondřej Surý's repository, checked with its signing key. Opcache
# is part of PHP itself from 8.5, so it needs no package of its own. curl and gpg are only needed to set this up.
RUN apt-get update \
    && apt-get dist-upgrade --yes \
    && apt-get install --yes --no-install-recommends ca-certificates curl gpg \
    && curl --fail --silent --show-error --location https://packages.sury.org/php/apt.gpg \
        | gpg --dearmor --output /usr/share/keyrings/sury-php.gpg \
    && echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/ trixie main" \
        > /etc/apt/sources.list.d/sury-php.list \
    && apt-get update \
    && apt-get install --yes --no-install-recommends \
        apache2 \
        cron \
        libapache2-mod-php8.6 \
        openssl \
        php8.6-cli \
        php8.6-mbstring \
        php8.6-pgsql \
        supervisor \
        unzip \
    && curl --fail --silent --show-error --location --output /usr/local/bin/composer \
        "https://getcomposer.org/download/${COMPOSER_VERSION}/composer.phar" \
    && echo "${COMPOSER_SHA256}  /usr/local/bin/composer" | sha256sum --check --strict \
    && chmod 755 /usr/local/bin/composer \
    && apt-get purge --yes --auto-remove curl gpg \
    && rm --recursive --force /var/lib/apt/lists/*

# Never show errors to visitors, as they can reveal paths and settings (Slim's error pages show the details in dev and
# staging instead), and don't say which PHP is running. The same goes for Apache, which mustn't list folders either.
# Keep sessions for as long as they can last without a request (see AdminSession, which also sets this).
RUN for PHP_INI in /etc/php/8.6/apache2/php.ini /etc/php/8.6/cli/php.ini; \
    do \
        sed --in-place \
            --expression 's;^display_errors = .*;display_errors = Off;' \
            --expression 's;^display_startup_errors = .*;display_startup_errors = Off;' \
            --expression 's;^expose_php = .*;expose_php = Off;' \
            --expression 's;^session.gc_maxlifetime = .*;session.gc_maxlifetime = 7200;' \
            "${PHP_INI}" \
        && grep --quiet '^expose_php = Off$' "${PHP_INI}"; \
    done \
    && sed --in-place \
        --expression 's;^ServerTokens .*;ServerTokens Prod;' \
        --expression 's;^ServerSignature .*;ServerSignature Off;' \
        /etc/apache2/conf-available/security.conf \
    && grep --quiet '^ServerTokens Prod$' /etc/apache2/conf-available/security.conf \
    && a2enmod php8.6 rewrite headers \
    && rm /etc/apache2/sites-enabled/000-default.conf

# The folder the sessions are kept in (see AdminSession), rather than /var/lib/php/sessions, which Debian's cron job
# empties of anything older than php.ini's 24 minutes. Only the web server can read it.
RUN mkdir -p /var/lib/php/tls-certificate-manager-sessions \
    && chown www-data:www-data /var/lib/php/tls-certificate-manager-sessions \
    && chmod 700 /var/lib/php/tls-certificate-manager-sessions

# The site's folder, owned by root, so the web server can't change the code, and readable by the web server's group
# only. The setgid bit makes everything created in it (e.g. by Composer, below) belong to that group too, and the
# umask of 027 makes it readable by the group and nobody else, so nothing needs a recursive chmod or chown afterwards.
RUN mkdir -p /var/www/site \
    && chown root:www-data /var/www/site \
    && chmod 2750 /var/www/site

# Install the PHP packages before adding the code, so a change to the code doesn't install them again. The dev-only
# ones (e.g. PHPStan) are left out. Composer keeps its cache and settings in a folder of its own, deleted once it's
# finished with, rather than in root's home folder, where they'd be left in the image. Its settings are build
# arguments, rather than ENV lines, so they aren't left set in the running container.
ARG COMPOSER_ALLOW_SUPERUSER=1
ARG COMPOSER_HOME=/tmp/composer
COPY --chown=root:www-data --chmod=u=rw,g=r,o= site/composer.json site/composer.lock /var/www/site/
RUN umask 027 \
    && composer install --working-dir=/var/www/site --no-dev --no-autoloader --no-interaction --no-progress \
    && rm --recursive --force "${COMPOSER_HOME}"

# Add the code, and the compiled JavaScript, with the same owner and permissions. The code in the image can't change,
# so Composer's autoloader is made authoritative: the packages' classes are found with one array lookup, with no file
# checks.
COPY --chown=root:www-data --chmod=u=rwX,g=rX,o= site /var/www/site
COPY --from=frontend --chown=root:www-data --chmod=u=rwX,g=rX,o= /build/public /var/www/site/public
RUN umask 027 \
    && composer dump-autoload --working-dir=/var/www/site --no-dev --classmap-authoritative --no-interaction \
    && rm --recursive --force /usr/local/bin/composer "${COMPOSER_HOME}"

# The site's Apache configuration: the settings the HTTP and HTTPS sites share are in a file of their own, which each
# includes. The HTTPS site is only enabled by startup.sh, when SSL_ENABLED=1.
COPY docker/apache-site-common.conf /etc/apache2/tls-certificate-manager-common.conf
COPY docker/apache-config.conf /etc/apache2/sites-enabled/tls-certificate-manager.conf
COPY docker/apache-ssl-config.conf /etc/apache2/sites-available/default-ssl.conf

COPY docker/supervisord.conf /etc/supervisor/conf.d/tls-certificate-manager.conf
COPY docker/startup.sh docker/create-env-file.php /root/
COPY docker/crons.conf /root/crons.conf
RUN crontab /root/crons.conf && rm /root/crons.conf

# Port 443 is only answered when SSL_ENABLED=1 (see startup.sh).
EXPOSE 80 443

WORKDIR /var/www/site
CMD ["/bin/bash", "/root/startup.sh"]
