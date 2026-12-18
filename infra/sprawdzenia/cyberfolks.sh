#!/bin/sh
# Read-only check, run over SSH on the TEST account only:
#   ssh -p 222 LOGIN@SERWER 'sh -s' < cyberfolks.sh
for c in rsync git wp mysqldump tar gzip zip php; do
  printf '%s: ' "$c"; command -v "$c" || echo BRAK
done
echo "--- PHP domyslne"; php -v 2>&1 | head -1
echo "--- dostepne PHP"; ls -d /opt/alt/php8*/usr/bin 2>/dev/null || echo brak
echo "--- WP-CLI"; wp --info 2>&1 | head -12
echo "--- public_html"; ls -ld "$HOME"/domains/*/public_html
echo "--- limity"; ulimit -a
