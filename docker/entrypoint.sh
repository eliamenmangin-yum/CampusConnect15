#!/bin/sh
set -eu

export PORT="${PORT:-10000}"

# Render Nginx config with the dynamic $PORT expected by Render
envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

# Verify TLS CA certificate exists and ensure PHP-FPM (www-data) can read it before config:cache
if [ -n "${MYSQL_ATTR_SSL_CA:-}" ]; then
    if [ ! -f "${MYSQL_ATTR_SSL_CA}" ]; then
        echo "ERROR: MYSQL_ATTR_SSL_CA points to missing file: ${MYSQL_ATTR_SSL_CA}" >&2
        exit 1
    fi
    if ! su -s /bin/sh www-data -c "test -r \"${MYSQL_ATTR_SSL_CA}\""; then
        mkdir -p /run/secrets
        chown root:www-data /run/secrets
        chmod 0750 /run/secrets
        cp "${MYSQL_ATTR_SSL_CA}" /run/secrets/tidb-ca.pem
        chown www-data:www-data /run/secrets/tidb-ca.pem
        chmod 0400 /run/secrets/tidb-ca.pem
        export MYSQL_ATTR_SSL_CA=/run/secrets/tidb-ca.pem
    fi
    if ! su -s /bin/sh www-data -c "test -r \"${MYSQL_ATTR_SSL_CA}\""; then
        echo "ERROR: MYSQL_ATTR_SSL_CA is not readable by www-data: ${MYSQL_ATTR_SSL_CA}" >&2
        exit 1
    fi
fi

# Cache configuration, routes, and views at runtime using live environment variables
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure writable directories for PHP-FPM (www-data) AFTER caching as root
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Warn if APP_KEY or stderr logging is not configured for production
if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is not set. Laravel requests requiring encryption/sessions will fail." >&2
fi

if [ "${LOG_CHANNEL:-stack}" != "stderr" ]; then
    echo "WARNING: LOG_CHANNEL is '${LOG_CHANNEL:-stack}'. Set LOG_CHANNEL=stderr to view Laravel exceptions in Render Logs." >&2
fi

# Non-blocking read-only DB connectivity diagnostic for startup logs (capped at 10s)
timeout 10 su -s /bin/sh www-data -c "php artisan db:check" >&2 || echo "WARNING: Startup db:check did not pass (see details above)." >&2

# Start PHP-FPM in background, then run Nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"
