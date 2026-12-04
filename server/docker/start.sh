#!/bin/sh
# Runs on every container start (#242). Migrating here keeps the cloud database in step with
# the code that is live, and only ever from main, because Render deploys main. If a
# migration fails, the container exits and Render keeps the previous version running.
set -e

php artisan migrate --force --no-interaction
php artisan config:cache
php artisan route:cache

# The commands above ran as root; Apache's workers run as www-data and must write here.
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
