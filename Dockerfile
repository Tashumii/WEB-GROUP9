# Sales Tracker (CodeIgniter 4) on Fly.io: PHP 8.3 + Apache, listening on 8080.

# --- Stage 1: install PHP dependencies (no dev packages) ---------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# The composer image has no ext-intl; the final image does, so skip the platform check here.
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts --ignore-platform-reqs

# --- Stage 2: runtime ---------------------------------------------------------
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" intl mysqli zip gd \
 && a2enmod rewrite remoteip \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && rm -rf /var/lib/apt/lists/*

# Apache: serve /public on port 8080 (Fly's default internal_port) and pass the real visitor IP through.
COPY deploy/fly/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php-overrides.ini $PHP_INI_DIR/conf.d/zz-sales-tracker.ini
RUN sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf

COPY --from=vendor /app /var/www/html

# Writable folders (the .dockerignore leaves them empty), then the start-up script.
RUN mkdir -p /var/www/html/writable/cache /var/www/html/writable/logs /var/www/html/writable/session \
             /var/www/html/writable/uploads /var/www/html/writable/debugbar \
 && chown -R www-data:www-data /var/www/html/writable

COPY deploy/fly/docker-entrypoint.sh /usr/local/bin/docker-entrypoint-fly.sh
# Strip Windows line endings in case the file was committed from Windows, then make it executable.
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint-fly.sh && chmod +x /usr/local/bin/docker-entrypoint-fly.sh

WORKDIR /var/www/html
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/docker-entrypoint-fly.sh"]
CMD ["apache2-foreground"]
