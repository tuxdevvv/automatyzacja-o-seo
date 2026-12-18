#!/bin/sh
# Builds dist/panel.zip: the panel ready to upload to Getspace (with vendor/, without dev tools).
set -eu
ROOT=$(cd "$(dirname "$0")/.." && pwd)
BUILD=$(mktemp -d)
trap 'rm -rf "$BUILD"' EXIT

cd "$ROOT"
# Only files git knows or would track: skips .env, vendor/, node_modules/ via .gitignore.
git ls-files --cached --others --exclude-standard -- web \
  | grep -Ev '^web/(tests/|phpunit\.xml$|\.env)' \
  | while read -r f; do [ -f "$f" ] && echo "$f"; done \
  | tar -cf - -T - | tar -xf - -C "$BUILD"
mkdir -p "$BUILD/web/resources/contracts"
cp contracts/job.schema.json "$BUILD/web/resources/contracts/"

cd "$BUILD/web"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --quiet

find vendor -name .git -prune -exec rm -rf {} +
mkdir -p "$ROOT/dist"
rm -f "$ROOT/dist/panel.zip"
zip -rq "$ROOT/dist/panel.zip" .
echo "Zbudowano: dist/panel.zip ($(du -h "$ROOT/dist/panel.zip" | cut -f1), $(unzip -Z1 "$ROOT/dist/panel.zip" | wc -l) plikow)"
