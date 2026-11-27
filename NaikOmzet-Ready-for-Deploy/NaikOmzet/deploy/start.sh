#!/bin/sh
set -eu

PORT="${PORT:-10000}"
# Render injects RENDER_EXTERNAL_URL after the service has been created.
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# Apache must listen on Render's assigned port.
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:10000/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure Laravel writable paths exist at runtime.
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Apply schema updates to the external PostgreSQL database.
php artisan migrate --force
# Safe to call on every boot: DatabaseSeeder exits when a user already exists.
php artisan db:seed --force

exec apache2-foreground
