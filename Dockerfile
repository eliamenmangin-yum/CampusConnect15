# syntax=docker/dockerfile:1

FROM php:8.3-fpm-alpine

WORKDIR /var/www/html

# Install runtime dependencies, Nginx, envsubst (gettext), and build PHP extensions
RUN apk add --no-cache \
        nginx \
        gettext \
        icu-libs \
        libzip \
        ca-certificates \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        bcmath \
        intl \
        opcache \
        pcntl \
        zip \
    && apk del .build-deps \
    && mkdir -p /run/nginx /etc/nginx/templates

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy Composer manifests first for better build layer caching
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# Copy application source (sensitive/local files excluded via .dockerignore)
COPY . .

# Complete Composer autoloader and Laravel package discovery
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Copy PHP, PHP-FPM, Nginx, and entrypoint configurations
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-render.conf
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize line endings in case the repo was checked out with CRLF on Windows
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
