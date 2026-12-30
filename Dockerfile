# syntax=docker/dockerfile:1

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-req=ext-zip
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM dunglas/frankenphp:php8.3-alpine AS production

ENV SERVER_NAME=":8080" \
    SERVER_ROOT="/app/public" \
    APP_ENV="production" \
    APP_DEBUG="false" \
    LOG_CHANNEL="stderr" \
    LOG_LEVEL="warning" \
    DB_CONNECTION="sqlite" \
    DB_DATABASE="/app/storage/app/database/database.sqlite" \
    XDG_CONFIG_HOME="/tmp/caddy/config" \
    XDG_DATA_HOME="/tmp/caddy/data"

WORKDIR /app

RUN install-php-extensions \
    pdo_sqlite \
    mbstring \
    bcmath \
    gd \
    zip \
    intl \
    opcache

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf "upload_max_filesize=12M\npost_max_size=14M\nmemory_limit=256M\n" > "$PHP_INI_DIR/conf.d/99-app.ini"

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/app/database \
        storage/app/evidence/outage-evidence \
        storage/fonts \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/cache \
        storage/logs \
        bootstrap/cache \
        /data \
        /config \
        /tmp/caddy/config \
        /tmp/caddy/data \
    && rm -f public/hot package.json package-lock.json vite.config.js \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /data /config /tmp/caddy

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD php -r '$p = preg_match("/:([0-9]+)$/", (string) getenv("SERVER_NAME"), $m) ? $m[1] : "8080"; exit(@file_get_contents("http://127.0.0.1:{$p}/up") === false ? 1 : 0);'

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
