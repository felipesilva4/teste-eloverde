FROM composer:2 AS composer
FROM php:8.3-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --chmod=755 entrypoint.sh /usr/local/bin/start-laravel

WORKDIR /var/www/html

ENTRYPOINT ["start-laravel"]
CMD ["php-fpm"]
