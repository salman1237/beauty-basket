#!/bin/sh
# Runs on every container start (serversideup entrypoint.d). Idempotent.
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

# The core queries the settings table (and needs default_locale) while booting once APP_INSTALLED=true, so a fresh
# database is set up with the "not installed" flag, exactly like the web installer, and flipped to installed at runtime.
APP_INSTALLED=false php artisan migrate --force
APP_INSTALLED=false php artisan package:discover --ansi
php artisan storage:link --force >/dev/null 2>&1 || true
APP_INSTALLED=false php artisan beauty-basket:provision --force
# No config:cache / route:cache: routes are registered per locale prefix at boot and the core reads env() directly.
php artisan view:cache
