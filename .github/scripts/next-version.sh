#!/bin/bash
# Prints the version that follows another, for a release with nothing but updates in it: the next patch version
# (3.0.0 to 3.0.1), or the next pre-release (3.0.0-alpha2 to 3.0.0-alpha3) while the version is a pre-release.
#
# Usage: next-version.sh <version>
set -o errexit -o nounset -o pipefail

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 <version>" >&2
    exit 1
fi

VERSION="$1"

if [[ "${VERSION}" =~ ^([0-9]+)\.([0-9]+)\.([0-9]+)$ ]]; then
    echo "${BASH_REMATCH[1]}.${BASH_REMATCH[2]}.$(( BASH_REMATCH[3] + 1 ))"
elif [[ "${VERSION}" =~ ^([0-9]+\.[0-9]+\.[0-9]+-[0-9A-Za-z.-]*[A-Za-z.-])([0-9]+)$ ]]; then
    echo "${BASH_REMATCH[1]}$(( 10#${BASH_REMATCH[2]} + 1 ))"
else
    echo "Can't work out the version after \"${VERSION}\": it must be like 3.0.0, or 3.0.0-alpha2." >&2
    exit 1
fi
