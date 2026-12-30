#!/bin/sh
set -e

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

umask 0027

mkdir -p \
    /app/storage/app/database \
    /app/storage/app/evidence/outage-evidence \
    /app/storage/fonts \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/framework/cache \
    /app/storage/logs \
    "${XDG_CONFIG_HOME:-/tmp/caddy/config}" \
    "${XDG_DATA_HOME:-/tmp/caddy/data}"

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    if [ ! -f "${DB_DATABASE}" ]; then
        touch "${DB_DATABASE}"
    fi
fi

if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
