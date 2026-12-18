# ydan-biad backend — Render (Docker) image
FROM php:8.4-cli

# System libraries + PHP extensions (PostgreSQL, zip, intl, gd for uploads)
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpq-dev default-mysql-client libzip-dev libicu-dev libpng-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql pgsql pdo_mysql zip intl gd bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependencies first (layer cache)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN printf "opcache.enable=1\nopcache.memory_consumption=128\n" > /usr/local/etc/php/conf.d/opcache.ini
EXPOSE 10000
ENTRYPOINT ["entrypoint.sh"]
