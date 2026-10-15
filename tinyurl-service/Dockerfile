FROM php:8.4-cli-alpine

RUN set -eux; \
    apk add --no-cache bash git icu-dev libzip-dev oniguruma-dev unzip zip $PHPIZE_DEPS; \
    docker-php-ext-install -j"$(nproc)" bcmath intl pdo_mysql zip; \
    apk del --no-network $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# Run from the mounted project, so edits to it apply on the next restart.
ENTRYPOINT ["sh", "/var/www/html/docker/entrypoint.sh"]
