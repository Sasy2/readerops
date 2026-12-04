# The API image for Render (#242). Render has no PHP runtime, so the server ships as Docker.
# Build from server/: `docker build -t readerops-api .`

FROM composer:2 AS composer

# Same PHP version and extensions as CI (.github/workflows/ci.yml). OPcache is built into
# PHP 8.5, so it is not installed here.
FROM php:8.5-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libicu-dev unzip \
    && docker-php-ext-install pdo_pgsql pgsql intl bcmath \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite

# Apache serves public/ and listens on $PORT: Render sets it (default 10000), 8080 runs locally.
ENV PORT=8080 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!Listen 80$!Listen ${PORT}!' /etc/apache2/ports.conf \
    && sed -ri 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf

# Production defaults; secrets and per-environment values come from Render's settings.
# Logs go to stderr so Render shows them, and the container keeps no log files. Cache,
# sessions and queue match .env.example: there is no queue worker, so jobs run inline.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    CACHE_STORE=file \
    SESSION_DRIVER=file \
    QUEUE_CONNECTION=sync

WORKDIR /var/www/html

COPY --from=composer /usr/bin/composer /usr/bin/composer
# Dependencies first, so code changes reuse this layer.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/start.sh /usr/local/bin/start
RUN chmod +x /usr/local/bin/start

CMD ["start"]
