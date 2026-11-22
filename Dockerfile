# syntax=docker/dockerfile:1

###############################################################################
# Stage 0: PHP dependencies source.
# The Filament admin theme (resources/css/filament/admin/theme.css) imports
# CSS from vendor/filament, so the Node build needs vendor/ present.
###############################################################################
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-scripts \
        --no-autoloader \
        --no-interaction \
        --no-progress \
        --ignore-platform-reqs

###############################################################################
# Stage 1: Front-end assets (Vite).
###############################################################################
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
COPY --from=vendor /app/vendor ./vendor
RUN npm run build && rm -f public/hot

###############################################################################
# Stage 2: Runtime (PHP 8.4 + Apache).
###############################################################################
FROM php:8.4-apache AS runtime

ENV PORT=10000 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype6-dev \
        unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        intl \
        gd \
        exif \
        zip \
        bcmath \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# mbstring is compiled into the official php image; it is verified below
# instead of rebuilt (rebuilding it triggers "Module already loaded" warnings).

# Fail the build if a required extension is missing or pdo_mysql slipped in
# (config/database.php references Pdo\Mysql, which must not be loaded here).
RUN set -eu; \
    for ext in pdo_pgsql intl gd exif zip mbstring bcmath "Zend OPcache"; do \
        php -m | grep -qix "$ext" || { echo "missing PHP extension: $ext" >&2; exit 1; }; \
    done; \
    if php -m | grep -qix pdo_mysql; then echo "pdo_mysql must not be installed" >&2; exit 1; fi; \
    php -r 'exit(function_exists("imagecreatefromwebp") && function_exists("imagecreatefromjpeg") && function_exists("imagettftext") ? 0 : 1);'

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/zz-opcache.ini

# Apache: document root -> public/, listen on $PORT (Render injects it).
RUN a2enmod rewrite headers \
    && sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Empty runtime directories owned by www-data, created before composer install.
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY --chown=www-data:www-data . .
RUN composer install \
        --no-dev \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts \
        --no-interaction \
        --no-progress

# Scripts were skipped above, so run the needed post-install steps explicitly.
RUN php artisan package:discover --ansi \
    && php artisan filament:assets --ansi

COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN rm -f public/hot \
    && test -f public/build/manifest.json \
    && ln -sfn /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
