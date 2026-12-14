#!/bin/bash
# The container's startup script, which the image runs when the container starts. Don't run it by hand.

set -o errexit -o nounset -o pipefail

SITE_DIR=/var/www/site

# The .env file is outside the site's folder, so in development, where that folder is mounted from the host, the
# secrets in it aren't written into the checkout. Only root and the web server can read it.
ENV_FILE=/.env

# Set how opcache checks for changed files, by the environment. In staging and production, the code in the image can't
# change, so it never checks (a new image means a new container, with an empty cache). In development, the code is
# mounted from the host, so it checks on every request. It's written here, rather than with ${...} variables in an ini
# file, where a missing variable would silently switch checking off.
OPCACHE_INI_FILE=/etc/php/8.6/apache2/conf.d/zz-opcache-environment.ini

case "${ENVIRONMENT:-}" in
    production|staging)
        printf "opcache.enable=1\nopcache.validate_timestamps=0\n" > "${OPCACHE_INI_FILE}"
        ;;
    dev)
        printf "opcache.enable=1\nopcache.validate_timestamps=1\nopcache.revalidate_freq=0\n" > "${OPCACHE_INI_FILE}"
        ;;
    *)
        echo "ENVIRONMENT must be production, staging or dev, not \"${ENVIRONMENT:-}\"." >&2
        exit 1
        ;;
esac

# Create the .env file, readable only by root and the web server, as it holds the database password.
(umask 077 && /usr/bin/php /root/create-env-file.php "${ENV_FILE}")
chown root:www-data "${ENV_FILE}"
chmod 640 "${ENV_FILE}"

# The log file the site falls back to when it can't log to the database, which the web server and cron jobs (running
# as root) both write to.
LOG_DIR=/var/log/tls-certificate-manager
mkdir -p "${LOG_DIR}"
touch "${LOG_DIR}/app-logs.json"
chown www-data:www-data "${LOG_DIR}" "${LOG_DIR}/app-logs.json"
chmod 750 "${LOG_DIR}"
chmod 640 "${LOG_DIR}/app-logs.json"

# Serve HTTPS on port 443 when SSL_ENABLED is 1, with the certificate (followed by its chain) and its private key
# mounted at /etc/apache2/ssl/, and redirect plain HTTP to it (see apache-config.conf). If they're missing, a
# self-signed certificate is made, which clients will refuse until a real one is mounted. Anything else (or nothing)
# leaves HTTPS off: the HTTPS site and mod_ssl are disabled each time, so a container that's restarted with it switched
# off doesn't keep serving it.
SSL_DIR=/etc/apache2/ssl

if [[ "${SSL_ENABLED:-0}" == "1" ]]
then
    if [[ ! -f "${SSL_DIR}/fullchain.pem" || ! -f "${SSL_DIR}/private.pem" ]]
    then
        echo "SSL_ENABLED is 1, but ${SSL_DIR}/fullchain.pem or private.pem is missing, so making them." >&2
        mkdir -p "${SSL_DIR}"

        (umask 077 && openssl req \
            -x509 \
            -newkey rsa:3072 \
            -noenc \
            -days 365 \
            -subj "/CN=localhost" \
            -keyout "${SSL_DIR}/private.pem" \
            -out "${SSL_DIR}/fullchain.pem")
    fi

    a2enmod -q ssl
    a2ensite -q default-ssl
else
    a2dissite -q default-ssl || true
    a2dismod -q ssl || true
fi

# Bring the database up to date before the web server starts, retrying while the database is still starting up.
MAX_ATTEMPTS=30

for ATTEMPT in $(seq 1 "${MAX_ATTEMPTS}")
do
    if /usr/bin/php "${SITE_DIR}/scripts/migrate.php"
    then
        break
    fi

    if [ "${ATTEMPT}" -eq "${MAX_ATTEMPTS}" ]
    then
        echo "The database still couldn't be migrated after ${MAX_ATTEMPTS} attempts." >&2
        exit 1
    fi

    echo "Couldn't migrate the database yet, so trying again in 2 seconds..." >&2
    sleep 2
done

# Hand over to supervisord, which becomes the container's first process, runs Apache and cron, and stops them
# gracefully when the container is stopped (see docker/supervisord.conf).
exec /usr/bin/supervisord --nodaemon --configuration /etc/supervisor/supervisord.conf
