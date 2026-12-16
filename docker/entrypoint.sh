#!/bin/sh
set -eu

export PORT="${PORT:-10000}"

# Render Nginx config with the dynamic $PORT expected by Render
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

# Verify TLS CA certificate exists when configured (never print certificate contents)
if [ -n "${MYSQL_ATTR_SSL_CA:-}" ] && [ ! -f "${MYSQL_ATTR_SSL_CA}" ]; then
    echo "ERROR: MYSQL_ATTR_SSL_CA points to missing file: ${MYSQL_ATTR_SSL_CA}" >&2
    exit 1
fi

if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is not set. Laravel requests will fail until APP_KEY is configured." >&2
fi

# Ensure writable directories for PHP-FPM (www-data)
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Cache configuration, routes, and views at runtime using live environment variables
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start PHP-FPM in background, then run Nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"
