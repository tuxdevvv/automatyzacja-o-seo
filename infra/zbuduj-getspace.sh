#!/bin/sh
# Builds dist/panel-getspace.zip: dist/panel.zip plus a fresh production .env and the
# self-deleting hosting check. The result holds a secret key: never commit or share it.
set -eu
ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
sh infra/zbuduj-zip.sh
sh infra/sprawdz-zip.sh dist/panel.zip

STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$STAGE/public"
cat > "$STAGE/.env" <<ENV
APP_NAME="Kopalnia Stron Panel"
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=${APP_URL:-https://panel.kopalniastron.pl}
APP_LOCALE=pl
LOG_CHANNEL=single
LOG_LEVEL=warning
DB_CONNECTION=sqlite
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
# Empty = the worker API refuses everything. Set together with the worker (stage 5).
WORKER_SECRET=
ENV
cp infra/sprawdzenia/getspace.php "$STAGE/public/sprawdz-getspace.php"

cp dist/panel.zip dist/panel-getspace.zip
(cd "$STAGE" && zip -q "$ROOT/dist/panel-getspace.zip" .env public/sprawdz-getspace.php)
# Contents for public_html when the document root cannot point at panel/public.
WEB=$(mktemp -d)
cp web/public/.htaccess web/public/favicon.ico web/public/robots.txt "$WEB/"
cp infra/getspace/index.php "$WEB/index.php"
cp infra/sprawdzenia/getspace.php "$WEB/sprawdz-getspace.php"
rm -f dist/public_html-getspace.zip
(cd "$WEB" && zip -q "$ROOT/dist/public_html-getspace.zip" .htaccess favicon.ico robots.txt index.php sprawdz-getspace.php)
rm -rf "$WEB"
echo "Do public_html: dist/public_html-getspace.zip"
echo "Gotowe do wgrania: dist/panel-getspace.zip (zawiera klucz APP_KEY - nie udostepniaj)"
