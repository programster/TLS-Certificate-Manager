#!/bin/bash
# Lists the updates a published image is missing that are worth releasing a new version for: those from Debian's
# security repository, and new versions of PHP (from sury.org). Prints one line per package, as "apt list" does, or
# nothing if there are none. Debian's other updates (e.g. from point releases) aren't listed, as they wait for the
# next release.
#
# Usage: find-image-updates.sh <image>, e.g. find-image-updates.sh programster/tls-certificate-manager:3.0.1
set -o errexit -o nounset -o pipefail

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 <image>" >&2
    exit 1
fi

IMAGE="$1"

# The image's own apt, as root, with no network beyond fetching the package lists. "apt list" warns on stderr that its
# output may change, which is why that's discarded, and its first line is "Listing...".
UPGRADABLE=$(
    docker run --rm --user root --entrypoint bash "${IMAGE}" \
        -c 'apt-get update --quiet --quiet > /dev/null && apt list --upgradable 2> /dev/null'
)

# A package's line starts with "name/suite,...", e.g. "libssl3t64/stable-security 3.5.1-1+deb13u2 amd64 [...]".
printf '%s\n' "${UPGRADABLE}" \
    | grep --extended-regexp '^[^/ ]+/[^ ]*-security[ ,]|^(php[0-9.]*-[^/ ]*|libapache2-mod-php[0-9.]*)/' \
    || true
