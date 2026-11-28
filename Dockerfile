# ============================================
# Laravel 12 + Vue Production Dockerfile
# PHP 8.3 + PHP-FPM + Composer + Node.js
# ============================================

FROM php:8.3-fpm-alpine

WORKDIR /var/www/html

# System dependencies (includes nodejs and npm for Vue/Vite/Wayfinder build)
RUN apk add --no-cache \
    bash \
    git \
    curl \
    unzip \
    nodejs \
    npm \
    supervisor \
    icu-libs \
    libzip \
    libpng \
    freetype \
    libjpeg-turbo \
    oniguruma \
    $PHPIZE_DEPS

# PHP extension build dependencies
RUN apk add --no-cache --virtual .build-deps \
    icu-dev \
    libzip-dev \
    libpng-dev \
    freetype-dev \
    libjpeg-turbo-dev \
    oniguruma-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        gd \
        zip \
        intl \
        opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_NO_INTERACTION=1

# Install PHP dependencies first for caching
# Skip Composer scripts until the full application source is present. Package
# discovery and Wayfinder generation run explicitly after the application is copied.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader \
    --no-scripts

# Install Vue / Node dependencies first for caching
COPY package.json package-lock.json* ./
RUN npm ci --no-audit --no-fund || npm install --no-audit --no-fund

# install redis for store catching
RUN pecl install redis \
    && docker-php-ext-enable redis

# Copy Laravel + Vue application
COPY . .
COPY docker/supervisord.conf /etc/supervisord.conf

RUN export CACHE_STORE=array PERMISSION_CACHE_STORE=array QUEUE_CONNECTION=sync \
    && php artisan package:discover --ansi \
    && php artisan wayfinder:generate --with-form \
    && npm run build

# Remove node so the final image is lean, but keep the generated Wayfinder
# type files so the Vite plugin resolves them at build/utils time.
RUN rm -rf node_modules \
    && apk del npm

# Laravel directories and permissions
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && composer dump-autoload \
        --no-dev \
        --optimize \
        --no-scripts \
    && chown -R www-data:www-data storage bootstrap/cache

# Production PHP configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# OPcache
RUN { \
    echo "opcache.enable=1"; \
    echo "opcache.enable_cli=0"; \
    echo "opcache.memory_consumption=128"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=20000"; \
    echo "opcache.validate_timestamps=0"; \
    } > "$PHP_INI_DIR/conf.d/opcache-recommended.ini"

EXPOSE 9000

CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisord.conf"]
