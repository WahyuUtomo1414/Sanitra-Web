# syntax=docker/dockerfile:1
#
# Image aplikasi Sanitra. Satu Dockerfile, dua target:
#   - app : PHP 8.4-FPM berisi kode, vendor, dan aset (dipakai service app, queue, scheduler)
#   - web : Nginx berisi folder public (dipakai service nginx)
# Panduan lengkap: docs/docker.md

ARG PHP_VERSION=8.4

# ---------------------------------------------------------------------------
# 1. Dependency PHP (tanpa paket dev, tanpa menjalankan script artisan)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
        --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---------------------------------------------------------------------------
# 2. Aset Vite (halaman non-panel); panel Filament tidak memakai Vite
# ---------------------------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# 3. Aplikasi (PHP-FPM)
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-bookworm AS app

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl zip gd bcmath exif pcntl redis \
    && rm -rf /tmp/* /var/lib/apt/lists/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-sanitra.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-sanitra.conf
COPY docker/entrypoint.sh /usr/local/bin/sanitra-entrypoint

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && php artisan filament:assets \
    && php artisan storage:link \
    && chown -R www-data:www-data storage bootstrap/cache public \
    && chmod +x /usr/local/bin/sanitra-entrypoint

USER www-data
ENTRYPOINT ["sanitra-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# 4. Web server (Nginx) yang meneruskan PHP ke service app
# ---------------------------------------------------------------------------
FROM nginx:1.27-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
