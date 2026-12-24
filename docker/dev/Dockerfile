# Local development image: FrankenPHP + Octane with file watching.
# Pinned extension installer: see docker/production/Dockerfile.
FROM mlocati/php-extension-installer:2.12.0 AS extension-installer

FROM dunglas/frankenphp:1.13.0-php8.4-trixie

COPY --from=extension-installer /usr/bin/install-php-extensions /usr/local/bin/install-php-extensions

# phpredis pinned to 6.3.0: 6.4.0 (Dec 2026) fails to build with this installer (it asks for phpser headers).
RUN install-php-extensions pdo_mysql redis-6.3.0 pcntl intl zip bcmath opcache gd exif \
 && apt-get update \
 && apt-get install -y --no-install-recommends git unzip nodejs \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
