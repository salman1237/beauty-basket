#!/bin/sh
# Runs on every container start (serversideup entrypoint.d). Idempotent.
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env
php artisan package:discover --ansi
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan beauty-basket:provision --force
# No config:cache / route:cache: routes are registered per locale prefix at boot and the core reads env() directly.
php artisan view:cache
