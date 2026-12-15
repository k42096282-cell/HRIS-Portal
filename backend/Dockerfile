# ============================================================
# Portal HRIS — Laravel 11 Backend (PHP 8.2 + FPM + Nginx)
# Multi-stage build: composer install → production image
# ============================================================

# ── Stage 1: Composer dependencies ──────────────────────────
FROM composer:2.8 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ── Stage 2: Production PHP-FPM image ───────────────────────
FROM php:8.2-fpm-alpine AS production

LABEL maintainer="The Bridge Holding Co. <it@thebridgeco.com>"
LABEL description="Portal HRIS — Laravel 11 Backend API"

# System dependencies
RUN apk add --no-cache \
    bash \
    curl \
    freetype-dev \
    gmp-dev \
    icu-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    openssl-dev \
    shadow \
    supervisor \
    unzip

# PHP extensions
RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        exif \
        gd \
        gmp \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pcntl \
        zip

# PHP config tuning for production
COPY docker/php/php.ini /usr/local/etc/php/conf.d/portal-hris.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Create app user (non-root)
RUN addgroup -g 1000 appgroup && \
    adduser -u 1000 -G appgroup -s /bin/bash -D appuser

WORKDIR /var/www/html

# Copy vendor from stage 1
COPY --from=vendor /app/vendor ./vendor

# Copy application source
COPY --chown=appuser:appgroup . .

# Fix storage & cache permissions
RUN mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache && \
    chown -R appuser:appgroup storage bootstrap/cache && \
    chmod -R 775 storage bootstrap/cache

# Supervisord config (PHP-FPM + Laravel queue worker)
COPY docker/supervisord/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

USER appuser

EXPOSE 9000

# Entrypoint: waits for DB, runs migrations, optimises, then starts supervisord
ENTRYPOINT ["/bin/bash", "/var/www/html/docker/entrypoint.sh"]
