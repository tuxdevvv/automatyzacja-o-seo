#!/bin/sh
# End-to-end gate: a task queued in the panel is leased by the worker over signed HTTP,
# executed over SSH on the fake hosting, and its result lands back in the panel.
set -u
COMPOSE=$1
RUNTIME=infra/fake-hosting/runtime
cleanup() { $COMPOSE down -v --remove-orphans >/dev/null 2>&1; }
trap cleanup EXIT

$COMPOSE up -d --build --wait panel hosting || { echo "NIEZALICZONE: kontenery nie wstaly"; exit 1; }

# Registry as the worker keeps it at home: alias -> SSH details (host key recorded "at onboarding").
cat > $RUNTIME/hostings.toml <<TOML
[sites.test-wordpress]
host = "hosting"
port = 222
username = "testklient"
key = "/runtime/client_key"
host_key = "$(cut -d' ' -f1,2 $RUNTIME/host_key.pub)"
domain = "wordpress.test"
TOML

TASK=$($COMPOSE exec -T panel php artisan worker:enqueue site.check test-wordpress | tr -d '\r')
echo "Zadanie w panelu: $TASK"

$COMPOSE run --rm \
  -e PANEL_URL=http://panel:8000 \
  -e WORKER_SECRET=e2e-test-secret-not-used-anywhere-real-0123 \
  -e WORKER_HOSTINGS=/runtime/hostings.toml \
  worker python -m worker --once

SHOW=$($COMPOSE exec -T panel php artisan worker:show "$TASK" | tr -d '\r')
echo "Stan w panelu: $SHOW"
HEARTBEATS=$($COMPOSE exec -T paneldb mariadb -upanel -ppanel panel_test -N -e 'select count(*) from worker_heartbeats' | tr -d '\r')

case "$SHOW" in
  *'"status":"done"'*'"result":{"wp_version":"7.2"}'*) ;;
  *) echo "NIEZALICZONE: brak wyniku 7.2 w panelu"; exit 1 ;;
esac
[ "$HEARTBEATS" -ge 1 ] || { echo "NIEZALICZONE: brak heartbeatu"; exit 1; }
echo "ZALICZONE: panel -> worker -> SSH -> panel (WordPress 7.2, heartbeat zapisany)"
