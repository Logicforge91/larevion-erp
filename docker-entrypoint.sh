#!/bin/sh
# Shared entrypoint for both production images:
#   - Dockerfile        (Apache mod_php)  -> server command: apache2-foreground
#   - Dockerfile.fpm    (nginx + PHP-FPM) -> server command: supervisord
# docker-compose overrides the command for worker/scheduler services;
# those must exec the given command instead of starting a web server.
#
# Env gates:
#   RUN_MIGRATIONS          migrate on boot (default true in server mode,
#                           false in command mode). Only ONE instance may
#                           run migrations; in compose only `app` sets it.
#   RUN_BACKGROUND_WORKERS  server mode only: also run queue worker +
#                           scheduler in this container (default true).
#                           Set false when worker/scheduler run as
#                           separate services (docker-compose*.yml).
#   PORT                    listen port (Render injects it). Default 80.

set -eu

cd /var/www/html

is_true() {
    case "${1:-}" in
        true|True|TRUE|1|yes) return 0 ;;
        *) return 1 ;;
    esac
}

is_number() {
    case "${1:-}" in
        ''|*[!0-9]*) return 1 ;;
        *) return 0 ;;
    esac
}

# Command mode: `docker run image php artisan queue:work ...`
if [ "$#" -gt 0 ]; then
    if is_true "${RUN_MIGRATIONS:-false}"; then
        php artisan migrate --force
    fi
    exec "$@"
fi

application_port="${PORT:-80}"

# --- PHP-FPM image: pool size from env -------------------------------
if [ -f /usr/local/etc/php-fpm.d/www.conf ]; then
    max_children="${PHP_FPM_MAX_CHILDREN:-16}"
    is_number "$max_children" || max_children=16
    # pm.max_spare_servers is 12; a pool smaller than that is invalid.
    [ "$max_children" -lt 12 ] && max_children=12
    sed -i "s/^pm.max_children.*/pm.max_children = ${max_children}/" \
        /usr/local/etc/php-fpm.d/www.conf
fi

# --- Apache image: listen port + mod_php workers from env ------------
if [ -f /etc/apache2/ports.conf ]; then
    sed -i "s/^Listen [0-9][0-9]*/Listen ${application_port}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${application_port}>/" \
        /etc/apache2/sites-available/000-default.conf

    workers="${APACHE_MAX_REQUEST_WORKERS:-16}"
    is_number "$workers" || workers=16
    [ "$workers" -lt 4 ] && workers=4
    sed -i "s/^[[:space:]]*MaxRequestWorkers.*/MaxRequestWorkers        ${workers}/" \
        /etc/apache2/mods-available/mpm_prefork.conf
fi

# --- PHP-FPM image: nginx listen port --------------------------------
if [ -f /etc/nginx/sites-enabled/default ]; then
    sed -i "s/^\(\s*listen\) 80 /\1 ${application_port} /" \
        /etc/nginx/sites-enabled/default
fi

if is_true "${RUN_MIGRATIONS:-true}"; then
    php artisan migrate --force
fi

# Cache framework boot files. route:cache can fail on closure routes in
# some apps; never let optimization break boot.
php artisan config:cache
php artisan view:cache
php artisan route:cache || true

background_workers=true
is_true "${RUN_BACKGROUND_WORKERS:-true}" || background_workers=false

# PHP-FPM image: supervisor owns php-fpm + nginx (+ optional workers).
if command -v supervisord >/dev/null 2>&1; then
    if [ "$background_workers" = "true" ]; then
        for program in queue-worker scheduler; do
            sed 's/^autostart=false/autostart=true/' \
                "/etc/supervisor/available.d/${program}.conf" \
                > "/etc/supervisor/conf.d/${program}.conf"
        done
    fi
    exec supervisord -c /etc/supervisor/supervisord.conf
fi

# Apache image (single-container mode, e.g. Render free): background
# queue + scheduler loops next to Apache. --timeout must cover the
# longest job (300s, see app/Jobs) and stay below queue retry_after
# (360s, config/queue.php); --queue must include `notifications`.
if [ "$background_workers" = "true" ]; then
    php artisan queue:work "${QUEUE_CONNECTION:-database}" \
        --queue=notifications,default --tries=3 \
        --timeout="${QUEUE_WORKER_TIMEOUT:-300}" --sleep=3 --max-time=3600 &

    while true; do
        php artisan schedule:run
        sleep 60
    done &
fi

exec apache2-foreground
