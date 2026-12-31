#!/bin/sh
# Container start: bring the database up to date, then serve.
set -e

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"

php artisan migrate --force

if [ -n "$ADMIN_LOGIN" ] && [ -n "$ADMIN_PASSWORD" ]; then
    php artisan owner:set --first-only --email="$ADMIN_LOGIN" --name="${ADMIN_NAME:-Admin}" --password="$ADMIN_PASSWORD" --no-interaction
fi

php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
