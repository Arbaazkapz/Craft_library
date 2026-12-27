# Test server for the craft library. Render builds it from render.yaml.
# It works without the hidden files that browser uploads leave out.
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libfreetype-dev libicu-dev libjpeg62-turbo-dev libpng-dev libpq-dev libwebp-dev libzip-dev unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" exif gd intl pcntl pdo_pgsql zip \
 && rm -rf /var/lib/apt/lists/* \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini $PHP_INI_DIR/conf.d/craft.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN : > /etc/apache2/ports.conf

WORKDIR /app/backend
COPY backend/composer.json backend/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY backend/ ./
RUN mkdir -p bootstrap/cache storage/logs storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views \
 && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
 && php artisan view:cache \
 && chown -R www-data:www-data bootstrap/cache storage
COPY docker/start.sh /usr/local/bin/craft-start

ENV PORT=10000
EXPOSE 10000
USER www-data
CMD ["bash", "/usr/local/bin/craft-start"]
