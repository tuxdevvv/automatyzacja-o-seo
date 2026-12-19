#!/bin/sh
# Getspace upload packages (no console there, so everything is prebuilt):
#   dist/panel-getspace.zip       the app for domains/<subdomain>/panel/ (with vendor/)
#   dist/public_html-getspace.zip what the browser may fetch: thin index.php, css, fonts
# First install only (MODE=install): the app zip also carries a fresh production .env with a
# new APP_KEY and a one-time INSTALL_TOKEN. Never commit or share it.
set -eu
MODE=${1:-update}
ROOT=$(cd "$(dirname "$0")/.." && pwd)
cd "$ROOT"
sh infra/zbuduj-zip.sh
sh infra/sprawdz-zip.sh dist/panel.zip
cp dist/panel.zip dist/panel-getspace.zip

if [ "$MODE" = install ]; then
  STAGE=$(mktemp -d)
  TOKEN=$(head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 40)
  cat > "$STAGE/.env" <<ENV
APP_NAME="Kopalnia Stron Panel"
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=${APP_URL:-https://panel.kopalniastron.pl}
APP_LOCALE=pl
LOG_CHANNEL=single
LOG_LEVEL=warning

# Fill in from DirectAdmin > MySQL (the account prefix is part of both names).
DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync

# One-time installer: https://<panel>/instalacja/<INSTALL_TOKEN>. Delete this line afterwards.
INSTALL_TOKEN=$TOKEN

# Empty = the worker API refuses everything. Set together with the worker (stage 5).
WORKER_SECRET=
ENV
  (cd "$STAGE" && zip -q "$ROOT/dist/panel-getspace.zip" .env)
  rm -rf "$STAGE"
  echo "Instalator: ${APP_URL:-https://panel.kopalniastron.pl}/instalacja/$TOKEN"
fi

WEB=$(mktemp -d)
cp -R web/public/. "$WEB/"
cp infra/getspace/index.php "$WEB/index.php"
rm -f "$WEB/hot" dist/public_html-getspace.zip
(cd "$WEB" && zip -qr "$ROOT/dist/public_html-getspace.zip" .)
rm -rf "$WEB"
echo "Gotowe: dist/panel-getspace.zip ($MODE), dist/public_html-getspace.zip"
