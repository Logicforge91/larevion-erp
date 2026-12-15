#!/bin/sh
# Cron/VM wrapper for the scheduled `db:backup` command.
#
# Use this on hosts where Laravel's scheduler runs via system cron
# (`* * * * * php artisan schedule:run`) only if you also want the
# backup as a standalone guarded job; in the Docker topologies the
# scheduler service already runs it daily at 02:15. flock prevents a
# slow dump from ever overlapping itself.
#
# Example crontab entry (runs 03:00 daily, logs appended):
#   0 3 * * * /path/to/larevion-erp/scripts/backup.sh >> /var/log/larevion-backup.log 2>&1

set -eu

APP_DIR="${APP_DIR:-/var/www/html}"
cd "$APP_DIR"

if command -v flock >/dev/null 2>&1; then
    exec flock -n /tmp/larevion-db-backup.lock \
        php artisan db:backup --include-files
fi

exec php artisan db:backup --include-files
