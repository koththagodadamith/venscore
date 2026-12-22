# Deployment-only Dockerfile for Render Free Web Service (Laravel 13 + PHP 8.3 + Apache)
# Local development stays Docker-free.

# Stage 1: Build Vite/Tailwind production assets
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# Stage 2: Production PHP 8.3 + Apache runtime
FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1

# Install system dependencies and required PHP extensions for Laravel 13,
# Supabase PostgreSQL (pdo_pgsql/pgsql), bcmath (Brick\Math scoring), intl, zip, gd, opcache.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libpq-dev \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libonig-dev \
        libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_pgsql \
        pgsql \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite and headers for Laravel routing and proxy support.
RUN a2enmod rewrite headers \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Copy Composer 2 binary from official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Production PHP defaults (tuned for Render Free 512MB RAM).
RUN { \
        echo "expose_php=Off"; \
        echo "memory_limit=256M"; \
        echo "upload_max_filesize=8M"; \
        echo "post_max_size=10M"; \
        echo "max_execution_time=60"; \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=8"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
    } > /usr/local/etc/php/conf.d/production.ini

WORKDIR /var/www/html

# Install production Composer dependencies first for better layer caching.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# Copy application source and compiled Vite assets from Stage 1.
COPY . .
COPY --from=assets /app/public/build ./public/build

# Run Laravel package discovery after application code is present.
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

# Configure Apache virtual host pointing to Laravel's public/ directory.
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/\${PORT}/10000/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

