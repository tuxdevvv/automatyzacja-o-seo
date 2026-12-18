#!/bin/sh
# Starts the fake hosting. Expects /runtime (shared with tests) holding client_key.pub;
# publishes its own host key there, the way the worker records a fingerprint at onboarding.
set -eu
U=testklient
H=/home/$U
WP=$H/domains/wordpress.test/public_html
STATIC=$H/domains/static.test/public_html

ssh-keygen -A >/dev/null
cp /etc/ssh/ssh_host_ed25519_key.pub /runtime/host_key.pub

install -d -m 700 -o $U -g $U $H/.ssh
install -m 600 -o $U -g $U /runtime/client_key.pub $H/.ssh/authorized_keys

if [ ! -f "$WP/wp-config.php" ]; then
  install -d -o $U -g $U "$WP" "$STATIC"
  cp -a /opt/wordpress/. "$WP/"
  cp -a /opt/static-site/. "$STATIC/"
  chown -R $U:$U $H/domains
  until mariadb-admin ping -h db -u wp -pwp --silent 2>/dev/null; do sleep 1; done
  su $U -c "wp config create --path=$WP --dbname=wp --dbuser=wp --dbpass=wp --dbhost=db --skip-check --quiet"
  su $U -c "wp core install --path=$WP --url=http://wordpress.test --title='Salon Testowy' \
    --admin_user=admin --admin_password=\"\$(head -c 18 /dev/urandom | base64)\" \
    --admin_email=admin@wordpress.test --skip-email --quiet"
fi

touch /run/hosting-ready
echo "fake-hosting ready"
exec /usr/sbin/sshd -D -e
