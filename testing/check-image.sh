#!/bin/bash
# Checks that a built TLS Certificate Manager image holds nothing sensitive, before it's pushed to Docker Hub, where anyone can look
# through every layer. It fails if the image has a file that looks secret or shouldn't be there (e.g. a .env file, a
# key, a .git folder, a database dump or the tests), or if its history (its build arguments and ENV lines) has
# anything like a password or token.
#
# Usage: testing/check-image.sh <image>, e.g. testing/check-image.sh programster/tls-certificate-manager:3.0.0-alpha1

set -o errexit -o nounset -o pipefail

if [ "$#" -ne 1 ]
then
    echo "Usage: $0 <image>" >&2
    exit 2
fi

IMAGE="$1"
PROBLEMS=0

# Every file in the image, from a container that's created but never started, so nothing in it runs.
CONTAINER_ID=$(docker create "${IMAGE}")
trap 'docker rm --force "${CONTAINER_ID}" > /dev/null' EXIT
FILE_LIST=$(docker export "${CONTAINER_ID}" | tar --list)

# Paths that should never be in the image. The system's own certificate authorities (ca-certificates) and Debian's
# packaged test files are fine, so only the site's folder and the usual places for secrets are checked for keys.
FORBIDDEN_PATTERNS=(
    '(^|/)\.env$'
    '(^|/)\.git/'
    '(^|/)\.idea/'
    '(^|/)id_(rsa|dsa|ecdsa|ed25519)$'
    '\.sql(\.gz)?$'
    '^var/www/site/.*\.(pem|key|p12|pfx|crt)$'
    '^var/www/site/(node_modules|testing)/'
    '^var/www/site/vendor/phpstan/'
    '^var/www/site/\.env'
    # Anything in these folders, but not the folders themselves, as one of Debian's packages makes an empty .ssh.
    '^root/\.(ssh|docker|composer)/.+'
)

for PATTERN in "${FORBIDDEN_PATTERNS[@]}"
do
    MATCHES=$(printf '%s\n' "${FILE_LIST}" | grep --extended-regexp "${PATTERN}" || true)

    if [ -n "${MATCHES}" ]
    then
        echo "The image has files it shouldn't (matching ${PATTERN}):" >&2
        printf '%s\n' "${MATCHES}" | sed 's/^/  /' >&2
        PROBLEMS=$((PROBLEMS + 1))
    fi
done

# The commands each layer was made with, which include build arguments and ENV lines.
HISTORY=$(docker history --no-trunc --format '{{.CreatedBy}}' "${IMAGE}")
ENVIRONMENT_VARIABLES=$(docker image inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "${IMAGE}")
SECRET_PATTERN='(password|passwd|secret|token|api[_-]?key|private[_-]?key)[[:space:]]*[=:]'

SECRET_MATCHES=$(
    printf '%s\n%s\n' "${HISTORY}" "${ENVIRONMENT_VARIABLES}" \
        | grep --ignore-case --extended-regexp "${SECRET_PATTERN}" \
        || true
)

if [ -n "${SECRET_MATCHES}" ]
then
    echo "The image's history or environment looks like it has a secret in it:" >&2
    printf '%s\n' "${SECRET_MATCHES}" | sed 's/^/  /' >&2
    PROBLEMS=$((PROBLEMS + 1))
fi

if [ "${PROBLEMS}" -gt 0 ]
then
    echo "${IMAGE} failed ${PROBLEMS} check(s), so it mustn't be pushed." >&2
    exit 1
fi

echo "${IMAGE} has nothing sensitive in it that the checks could find."
