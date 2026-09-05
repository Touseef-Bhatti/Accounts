#!/bin/sh
set -eu
cd /var/www/html
mkdir -p uploads/logos storage
php docker/desktop-init.php
chown -R www-data:www-data uploads storage
exec docker-php-entrypoint "$@"
