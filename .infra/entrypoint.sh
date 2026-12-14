#!/bin/sh
set -eu

if [ ! -f .env ]; then
    cp .env.example .env
fi

composer install --no-interaction --prefer-dist
composer check-platform-reqs
php artisan config:clear

if ! php -r 'require "vendor/autoload.php"; exit(empty(Dotenv\Dotenv::parse(file_get_contents(".env"))["APP_KEY"]));'; then
    php artisan key:generate --force
fi

php artisan migrate --seed --force
php artisan test

exec docker-php-entrypoint "$@"
