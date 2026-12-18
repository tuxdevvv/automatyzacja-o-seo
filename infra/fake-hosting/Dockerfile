# Fake shared hosting shaped like cyber_Folks RUN: SSH on port 222, key-only login,
# sites in ~/domains/<domain>/public_html, WP-CLI, rsync, mysqldump. For tests only.
FROM wordpress:7.2-php8.3-apache AS wordpress
FROM wordpress:cli-3.0.1-php8.3 AS wpcli

FROM ubuntu:24.04
ARG DEBIAN_FRONTEND=noninteractive
RUN sed -i 's|http://|https://|g' /etc/apt/sources.list.d/ubuntu.sources || true
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates \
       openssh-server rsync mariadb-client zip unzip git \
       php8.3-cli php8.3-mysql php8.3-xml php8.3-mbstring php8.3-curl php8.3-gd php8.3-zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=wpcli /usr/local/bin/wp /usr/local/bin/wp
COPY --from=wordpress /usr/src/wordpress /opt/wordpress
COPY infra/fake-hosting/sshd_config /etc/ssh/sshd_config.d/hosting.conf
COPY infra/fake-hosting/entrypoint.sh /entrypoint.sh
COPY infra/fake-hosting/static-site /opt/static-site

RUN useradd --create-home --shell /bin/bash testklient \
    && mkdir -p /run/sshd \
    && chmod +x /entrypoint.sh
EXPOSE 222
ENTRYPOINT ["/entrypoint.sh"]
