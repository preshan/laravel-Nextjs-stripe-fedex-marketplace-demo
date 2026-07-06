#!/bin/sh
set -e

cd /var/www

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist
fi

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link >/dev/null 2>&1 || true

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

exec "$@"
