#!/usr/bin/env sh

set -eu

mkdir -p \
    /var/www/html/bootstrap/cache \
    /var/www/html/storage/app \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data \
        /var/www/html/bootstrap/cache \
        /var/www/html/storage
fi

# Production guard: if "public/hot" exists, Laravel Vite points to a dev server
# and static assets from /build won't be used.
rm -f /var/www/html/public/hot

exec "$@"
