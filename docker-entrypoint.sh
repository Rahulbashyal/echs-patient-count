#!/bin/sh
set -e

PORT="${PORT:-80}"

sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

php artisan config:cache

attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 10 ]; then
        echo "Database is not reachable after ${attempt} attempts." >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 3
done

php artisan db:seed --force

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
