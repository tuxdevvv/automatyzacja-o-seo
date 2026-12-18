# Ubuntu 24.04 ships PHP 8.3, the same line as Getspace. Composer comes from the official image.
FROM ubuntu:24.04
ARG DEBIAN_FRONTEND=noninteractive
RUN sed -i 's|http://|https://|g' /etc/apt/sources.list.d/ubuntu.sources \
    || true
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates \
       php8.3-cli php8.3-xml php8.3-mbstring php8.3-sqlite3 php8.3-curl php8.3-intl php8.3-mysql unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /repo/web
