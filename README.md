# TLS Certificate Manager

- [What it's for](#what-its-for)
- [Requirements](#requirements)
- [Installing](#installing)
- [The web interface](#the-web-interface)
- [Auth tokens and their levels](#auth-tokens-and-their-levels)
- [The API](#the-api)
- [Upgrading from the old version](#upgrading-from-the-old-version)
- [Development](#development)
- [Releasing](#releasing)
- [Licence](#licence)

## What it's for

It stores TLS certificates, and gives each server or service the ones it may use. Each service gets an auth token,
which can only read the certificate bundles it's been given, so a service never sees another's private keys.

It doesn't make certificates itself: a renewal tool (such as tls-cert-generator) uploads them through the API, and
services fetch them, e.g. with the [PHP SDK](https://github.com/programster/package-tls-cert-manager-sdk).

The web interface shows every certificate bundle, when each expires and whether anything about it looks wrong, and
lets administrators manage the bundles, the auth tokens and which bundles each token can use.

It's published as a Docker image, [`programster/tls-certificate-manager`](https://hub.docker.com/r/programster/tls-certificate-manager),
with a tag for each version.

## Requirements

- Docker, with Docker Compose.
- A reverse proxy that serves HTTPS in front of it, or a certificate for it to serve itself (see `SSL_ENABLED` in
  `.env.example`). Auth tokens and private keys must never cross a network unencrypted.

## Installing

1. Copy `docker-compose.yml` and `.env.example` from this repository into a folder of their own, and set the
   version you want in `docker-compose.yml`'s image. Copy `.env.example` to `.env`, and fill it in. Keep it private,
   as it holds the database's and SMTP server's passwords:

   ```bash
   cp .env.example .env
   chmod 600 .env
   ```

2. If the container serves HTTPS itself (`SSL_ENABLED=1`), put its certificate, followed by its chain, in
   `ssl/fullchain.pem`, and its private key in `ssl/private.pem`. If they're missing, it makes a self-signed
   certificate instead.

3. Start it:

   ```bash
   docker compose up --detach
   ```

   It creates and updates the database's tables itself, each time it starts.

4. Create the first administrator, who can then add the others in the web interface. It asks for the username, the
   password, and an email address for password resets, which can be left out:

   ```bash
   docker exec --interactive --tty tls-certificate-manager php /var/www/site/scripts/create-admin.php
   ```

5. Sign in to the web interface, and create the auth tokens on its **Auth tokens** page, e.g. a certificate creator
   token for the renewal tool, and a reader or full reader token for each service that fetches certificates.

To upgrade, change the image's version in `docker-compose.yml`, read the new version's upgrade notes, and run
`docker compose pull && docker compose up --detach`.

## The web interface

Sign in at the site's address with an administrator's account. After 5 failed sign-ins from one address in 15 minutes,
that address has to wait before trying again. Sign-ins expire after 2 hours without a request, and 12 hours at most,
and as soon as the administrator's password changes.

An administrator who has given an email address can reset a forgotten password, from the sign-in page's **Forgot your
password?** link, once the site can send email. It emails them
a link that works once, for an hour. The page says the same whether or not the address is an administrator's, so it
can't be used to find out whose it is. Each address can ask 5 times an hour, and each administrator can be sent 3 links
an hour.

The light and dark themes follow your browser's setting, unless you choose one with the sun and moon button, which is
remembered in a cookie. Click a table's column headings to sort it by that column.

- **Dashboard:** the counts of bundles and tokens, and the bundles that need attention, such as one that expires within
  21 days (and so may have failed to renew), has expired, or whose private key doesn't match its certificate.
- **Certificates:** every bundle, with the names it's valid for, when it expires and the tokens that can use it. Each
  bundle's page shows its certificate's details, and lets you rename it, replace its contents (e.g. after renewing it
  by hand), choose which tokens can use it, or delete it. A bundle's private key is never shown or downloaded in the
  web interface: only the API serves it, to the tokens allowed to read it.
- **Auth tokens:** every token, its level, the number of bundles it can use and when it was last used. Create a token,
  choose the bundles it can use, and revoke it when it's no longer needed. A token's secret is shown once, when it's
  created, as only a hash of it is kept, so if it's lost, create a new token and revoke the old one.
- **Administrators:** add or remove administrators, and change your own password, or the email address your password
  reset links are sent to (which asks for your password).
- **Settings:** how the site sends email, for password reset links: the SMTP server, its username and password (which
  is never shown again), who the emails are from, and the site's address, which the links point to. Send a test email
  to check them. They can also be set in `.env` (`SMTP_HOST` and the rest, in `.env.example`), but the ones saved on
  this page override those, and removing them here goes back to `.env`'s.
- **Logs:** what the site has logged, such as sign-ins, changes and errors, filtered by level, time and text. Logs are
  kept for 90 days.

Times are shown in UK time.

## Auth tokens and their levels

| Level | Value | What it can do |
| --- | --- | --- |
| Reader | 1 | Read the certificate bundles it's been given, e.g. for a service that uses them. |
| Certificate creator | 2 | Create bundles, and read, update and delete the ones it's been given, e.g. for a renewal tool. It's given each bundle it creates. |
| Full reader | 3 | Read every bundle, but not change anything. |
| Admin | 4 | Do anything through the API, including creating and revoking tokens. |

Readers and certificate creators only see the bundles they've been given. Full readers and admins can use every
bundle, so they aren't given any.

## The API

Every request is authenticated with HTTP Basic authentication: the token's ID (a UUID) as the username, and its secret
as the password, sent exactly as it was given out.

A token's secret starts with its level, so you can tell what a token can do by looking at it: `reader_`, `creator_`,
`fullreader_` or `admin_`, followed by 43 random letters and digits, e.g. `reader_kU9xQ2...`. The level is only a
label: the whole secret is hashed, so changing it makes the secret wrong, and a token's rights always come from the
database. Tokens made before this have a base64-encoded secret instead, which still works.

The examples use curl, and read the token from a file only you can read, rather than putting the secret on the command
line, where other users could see it in the process list:

```bash
umask 077
printf 'user = "%s:%s"\n' "${TOKEN_ID}" "${TOKEN_SECRET}" > ~/.tls-cert-manager-token
```

### Endpoints

| Method and path | Who can use it | Request body | Response |
| --- | --- | --- | --- |
| `GET /api/certs` | Any token | | The bundles the token can read: `[{"id", "name", "auth_tokens": [{"id", "name", "level", "description"}]}]` |
| `POST /api/certs` | Admin or certificate creator | `{"id", "name", "cert", "chain", "fullchain", "private_key"}` | 201 |
| `GET /api/certs/{id}` | A token that can read it | | `{"id", "name", "cert", "chain", "fullchain", "private_key"}` |
| `PATCH /api/certs/{id}` | Admin, or a certificate creator it's been given to | Any of `name`, `cert`, `chain`, `fullchain` and `private_key` | 200 |
| `DELETE /api/certs/{id}` | Admin, or a certificate creator it's been given to | | 200 |
| `GET /api/auth-tokens` | Admin | | `[{"id", "name", "level", "description", "certificates": [{"id", "name"}]}]` |
| `POST /api/auth-tokens` | Admin | `{"name", "description", "level"}` | 201, `{"id", "name", "level", "description", "token"}`, where `token` is the secret |
| `DELETE /api/auth-tokens/{id}` | Admin | | 200 |
| `GET /api/auth-token-assignments` | Admin | | `[{"id", "auth_token_id", "certificate_bundle_id"}]` |
| `POST /api/auth-token-assignments` | Admin | `{"auth_token_id", "certificate_bundle_id"}` | 201 |
| `DELETE /api/auth-token-assignments/{id}` | Admin | | 200 |

A bundle's ID is a UUID chosen by whoever creates it (any version). A new bundle's private key must match its
certificate, and if its `fullchain` is empty, it's made from the certificate and chain.

### Examples

Upload a bundle, from a JSON file with the fields above:

```bash
curl --config ~/.tls-cert-manager-token --fail-with-body \
  --request POST \
  --header 'Content-Type: application/json' \
  --data @bundle.json \
  "https://certs.example.com/api/certs"
```

Fetch a bundle's full chain and private key, e.g. with [jq](https://jqlang.org/):

```bash
umask 077

curl --config ~/.tls-cert-manager-token --fail-with-body --silent \
  "https://certs.example.com/api/certs/${BUNDLE_ID}" > bundle.json

jq --raw-output .fullchain bundle.json > fullchain.pem
jq --raw-output .private_key bundle.json > private.pem
rm bundle.json
```

Create a reader token, and give it a bundle:

```bash
curl --config ~/.tls-cert-manager-token --fail-with-body \
  --request POST \
  --header 'Content-Type: application/json' \
  --data '{"name": "web-server-1", "description": "The web server for example.com", "level": 1}' \
  "https://certs.example.com/api/auth-tokens"

curl --config ~/.tls-cert-manager-token --fail-with-body \
  --request POST \
  --header 'Content-Type: application/json' \
  --data "{\"auth_token_id\": \"${NEW_TOKEN_ID}\", \"certificate_bundle_id\": \"${BUNDLE_ID}\"}" \
  "https://certs.example.com/api/auth-token-assignments"
```

### Errors

A failed request gets the HTTP status that fits (400, 401, 403, 404, 405, 409, or 500 for anything unexpected), and a
body like this:

```json
{ "error": { "message": "That certificate bundle does not exist.", "code": -9 } }
```

The `code` says which error it was, where several share a status (see `site/enums/ErrorCodeEnum.php`). The main ones
are:

| Code | Status | Meaning |
| --- | --- | --- |
| -1 | 500 | Something unexpected went wrong. It's logged. |
| -2 | 404 | There's no such endpoint. |
| -3 | 405 | The endpoint doesn't accept that method. |
| -4 | 400 | The body isn't a JSON object. |
| -5 | 401 | The token's ID or secret is wrong. |
| -6 | 403 | The token isn't allowed to do that. |
| -7 | 400 | Required fields are missing. |
| -8 | 400 | A field is invalid. |
| -9, -10, -11 | 404 | There's no such certificate bundle, auth token, or assignment. |
| -12 | 409 | A bundle with that ID already exists. |
| -13 | 409 | A token with that name already exists. |
| -14 | 409 | The token has already been given that bundle. |
| -15 | 400 | That token's level can use every bundle, so it can't be given one. |
| -22 | 400 | The certificate can't be read, or the private key doesn't match it. |

## Upgrading from the old version

The API's routes, requests and responses are unchanged, so the SDK and the renewal tools carry on working. The only
differences are that errors which used to be a 500 now get the status that fits, every error has a `code`, and a
certificate creator token can now delete the bundles it's been given, as this README always said (the old code only
let admin tokens delete them).

- The environment admin token (`ADMIN_AUTH_TOKEN_ID` and `ADMIN_AUTH_TOKEN_HASH`) has gone: every token is now in
  the database, and managed on the web interface's **Auth tokens** page. Before upgrading, create a token in the web
  interface for anything that uses the environment admin token, as it stops working. The two settings can then be
  removed from `.env`, and are ignored if they're left.
- `PROXY_MODE` and `TRUSTED_PROXIES` are new and optional: set them if the site is behind a reverse proxy, so failed
  sign-ins are counted against the visitor's address rather than the proxy's. The email settings (`SMTP_HOST` and the
  rest) are new and optional too, as they can be set on the Settings page instead.
- The database's tables are updated when the new image starts. Existing bundles and tokens are kept.
- The database's image is now `postgres:16-trixie`, rather than `postgres:16.4-bullseye`: the same major version, so
  the data is used as it is, but with a newer version of the C library, which can sort some text differently. After
  the first deploy, rebuild the indexes on text, and record the new version, so PostgreSQL stops warning about it:

  ```bash
  docker exec --interactive --tty tls-certificate-manager-db sh -c 'psql --username "${POSTGRES_USER}" --dbname "${POSTGRES_DB}"'
  ```

  Then, in `psql`:

  ```sql
  REINDEX DATABASE CONCURRENTLY tls_cert_manager;
  ALTER DATABASE tls_cert_manager REFRESH COLLATION VERSION;
  ```

  (With your `DB_NAME`, if it's different.)
- Create the first administrator (see [Installing](#installing)), to use the web interface.
- New tokens' secrets start with their level (see [The API](#the-api)). Existing tokens keep working as they are. To
  give a token a secret that shows its level, create a new one and revoke the old one.

## Development

`docker-dev-compose.yml` builds the image here, and mounts `site/` into it, so an edit shows up on the next request.
Install the dependencies and compile the TypeScript in `site/` first, as the mounted folder brings its own:

```bash
cd site
composer install
npm install
npm run watch
```

Then, in another terminal:

```bash
docker compose --file docker-dev-compose.yml up --build
```

The front end is TypeScript, in `site/ts/`, compiled to ES modules in `site/public/js/` (which isn't committed), with
an entry module for each page that needs one. The site's classes have no namespaces, and are loaded by
`programster/autoloader`, from the folders listed in `site/bootstrap.php`.

Check the code with PHPStan, at its highest level:

```bash
cd site
vendor/bin/phpstan analyse
```

## Releasing

The GitHub workflow (`.github/workflows/image.yml`) builds the image on every push and pull request, and checks it:
PHPStan, nothing sensitive in it (`testing/check-image.sh`), and no known high or critical vulnerability with a fix
available (Trivy). For a version tag, it then publishes the image to Docker Hub as that version. Stable versions are
also published as `latest`, and pre-releases (e.g. `3.0.0-alpha1`) never are. A version that's already published is
never replaced.

```bash
git tag 3.0.0 && git push origin 3.0.0
```

It needs the repository's `DOCKERHUB_USERNAME` variable and `DOCKERHUB_TOKEN` secret (a Docker Hub access token that
can read and write the image), in Settings > Secrets and variables > Actions.

### Security updates

Every Monday, another workflow (`.github/workflows/security-updates.yml`) checks whether the newest published version
is missing any updates from Debian's security repository, or a new version of PHP. If it is, it releases the next
version with them, without anyone having to do anything:

- the next patch version, e.g. `3.0.0` to `3.0.1`, or the next pre-release while the newest is one, e.g.
  `3.0.0-alpha2` to `3.0.0-alpha3`.
- tagged on the same commit as the newest version, so nothing unreleased on `main` goes out with it.
- built, checked and published by the image workflow, as any other version is.

It then opens an issue listing the updates, as a reminder to deploy the new version. It can also be run by hand,
from the Actions tab.

## Licence

MIT. See [LICENSE](LICENSE).
