#!/bin/sh
# Gate for the upload package: nothing secret or dev-only inside, everything needed present.
set -u
ZIP=${1:-dist/panel.zip}
[ -f "$ZIP" ] || { echo "NIEZALICZONE: brak $ZIP"; exit 1; }
ALL=$(unzip -Z1 "$ZIP")
OURS=$(printf '%s\n' "$ALL" | grep -v '^vendor/')   # vendor/ ships harmless test fixtures (.env, .key)
FAIL=0

forbid() { # $1 = file list, $2 = regex
  hits=$(printf '%s\n' "$1" | grep -E "$2" | head -3)
  [ -n "$hits" ] && { echo "ZAKAZANE ($2):"; echo "$hits"; FAIL=1; }
}
forbid "$OURS" '(^|/)\.env($|\.)'
forbid "$OURS" '\.(pem|key|p12)$|(^|/)id_(rsa|ed25519)'
forbid "$OURS" '(^|/)auth\.json$'
forbid "$OURS" '^tests/|^phpunit\.xml$'
forbid "$ALL" '(^|/)node_modules/|(^|/)\.git/'
forbid "$ALL" '^vendor/(phpunit|mockery|fakerphp|nunomaduro/collision)/'

for required in artisan public/index.php vendor/autoload.php resources/contracts/job.schema.json resources/contracts/result.schema.json; do
  printf '%s\n' "$ALL" | grep -qx "$required" || { echo "BRAK: $required"; FAIL=1; }
done

[ "$FAIL" = 0 ] && echo "ZALICZONE: $ZIP ($(printf '%s\n' "$ALL" | wc -l) pozycji)" || echo "NIEZALICZONE: $ZIP"
exit "$FAIL"
