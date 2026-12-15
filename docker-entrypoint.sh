#!/bin/sh

set -eu

application_port="${PORT:-10000}"

sed -i "s/^Listen [0-9][0-9]*/Listen ${application_port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${application_port}>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force
php artisan config:cache
php artisan view:cache

exec apache2-foreground
