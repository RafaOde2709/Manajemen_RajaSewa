#!/bin/sh
set -e

# Ensure only mpm_prefork is loaded (prevents Railway MPM conflict on PHP 8.2-apache)
a2dismod mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Bind Apache to Railway's dynamic $PORT (falls back to 80 for local docker-compose)
LISTEN_PORT="${PORT:-80}"
if [ "$LISTEN_PORT" != "80" ]; then
    sed -i "s/^Listen .*/Listen ${LISTEN_PORT}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${LISTEN_PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

# Ensure CodeIgniter writable directories exist and are owned by www-data
mkdir -p \
    /var/www/html/writable/cache \
    /var/www/html/writable/debugbar \
    /var/www/html/writable/logs \
    /var/www/html/writable/session \
    /var/www/html/writable/uploads
chown -R www-data:www-data /var/www/html/writable
chmod -R 775 /var/www/html/writable

# Auto-run migrations & initial seed when running on Railway (or when AUTO_MIGRATE=true)
if [ -n "${RAILWAY_ENVIRONMENT:-}" ] || [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    echo "[entrypoint] Waiting for MySQL and running migrations..."
    ATTEMPT=1
    while [ "$ATTEMPT" -le 8 ]; do
        if php /var/www/html/spark migrate --all; then
            if [ "${AUTO_SEED:-false}" = "true" ]; then
                php /var/www/html/spark db:seed DatabaseSeeder || true
            fi
            break
        fi
        echo "[entrypoint] Migration attempt ${ATTEMPT}/8 failed; retrying in 3s..."
        ATTEMPT=$((ATTEMPT + 1))
        sleep 3
    done
fi

exec apache2-foreground
