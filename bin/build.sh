#!/usr/bin/env bash
# Builds the installable theme and plugin into dist/.
set -euo pipefail
cd "$(dirname "$0")/.."

( cd theme-src && { [ -d node_modules ] || npm ci; } && npm run --silent build )
find wp-content -name '*.php' -print0 | xargs -0 -n1 -P4 php -l > /dev/null

mkdir -p dist
rm -f dist/iron6.zip dist/iron6-core.zip
( cd wp-content/themes && zip -qr -X ../../dist/iron6.zip iron6 )
( cd wp-content/plugins && zip -qr -X ../../dist/iron6-core.zip iron6-core )
ls -lh dist/*.zip
