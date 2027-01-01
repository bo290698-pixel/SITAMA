#!/usr/bin/env bash
set -euo pipefail
cd /var/www/sitama
git pull origin main
php8.5 /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction
php8.5 artisan migrate --force
php8.5 artisan optimize
sudo systemctl reload php8.5-fpm
echo "Deploy selesai!"
