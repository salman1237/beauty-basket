# Production image for Beauty Basket (Laravel 10 / PHP 8.3). Built by Dokploy on the VPS.
FROM node:26-slim AS assets
WORKDIR /app
# npm workspaces: every modules/*/package.json must be present before `npm ci`.
COPY . .
RUN npm ci
RUN npm run build

FROM serversideup/php:8.3-fpm-nginx
USER root
RUN install-php-extensions gd intl bcmath zip exif pdo_mysql
ENV AUTORUN_ENABLED=false \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=16M \
    PHP_POST_MAX_SIZE=24M
WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
COPY modules ./modules
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN rm -rf public/storage tests node_modules \
 && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache storage/app/public \
 && chown -R www-data:www-data storage bootstrap/cache && chown www-data:www-data public
RUN cp .env.example .env && chown www-data:www-data .env
COPY docker/entrypoint.sh /etc/entrypoint.d/50-beauty-basket.sh
RUN chmod +x /etc/entrypoint.d/50-beauty-basket.sh
USER www-data
