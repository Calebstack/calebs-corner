#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan migrate --force

if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    php artisan app:create-user --email="${ADMIN_EMAIL}" --password="${ADMIN_PASSWORD}" --name="${ADMIN_NAME:-Caleb}" || true
fi

chown -R www-data:www-data storage bootstrap/cache
su -s /bin/bash www-data -c "php artisan schedule:work" &

exec apache2-foreground
