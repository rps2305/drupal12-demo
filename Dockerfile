# Production image. DDEV (not this file) is used for local development.
FROM composer:2.11.4 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --ignore-platform-reqs

FROM php:8.5.14-apache-trixie
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libavif-dev libzip-dev libicu-dev mariadb-client unzip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-avif; \
    docker-php-ext-install -j"$(nproc)" gd pdo_mysql zip intl bcmath; \
    pecl install apcu; docker-php-ext-enable apcu; \
    rm -rf /var/lib/apt/lists/*; \
    a2enmod rewrite headers expires remoteip; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-drupal.ini
COPY docker/php/apache.conf /etc/apache2/sites-available/000-default.conf
RUN sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY --from=vendor /app/ ./
COPY . .
RUN cp docker/php/settings.php web/sites/default/settings.php \
    && mkdir -p web/sites/default/files private \
    && chown -R www-data:www-data web/sites/default/files private \
    && chmod 0444 web/sites/default/settings.php
ENV PATH="/var/www/html/vendor/bin:${PATH}"
USER www-data
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=5 \
  CMD curl -fsS http://127.0.0.1:8080/core/misc/druplicon.png -o /dev/null && php -r 'new PDO("mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_NAME"), getenv("DB_USER"), getenv("DB_PASSWORD"));'
