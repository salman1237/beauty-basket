#!/bin/sh
# Runs on every container start (serversideup entrypoint.d). Idempotent.
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

# The core queries the settings table while booting once APP_INSTALLED=true, so on a fresh database
# the tables must exist first. Migrate with the "not installed" flag, as the web installer does.
APP_INSTALLED=false php artisan migrate --force
php artisan package:discover --ansi
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan beauty-basket:provision --force
# No config:cache / route:cache: routes are registered per locale prefix at boot and the core reads env() directly.
php artisan view:cache
