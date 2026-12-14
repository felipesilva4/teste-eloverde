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

# Set MySQL only for this process and PHP-FPM. Artisan tests use the original SQLite configuration.
export DB_CONNECTION=mysql DB_HOST=db DB_PORT=3306 DB_URL=''
export DB_DATABASE="$MYSQL_DATABASE" DB_USERNAME="$MYSQL_USER" DB_PASSWORD="$MYSQL_PASSWORD"

php artisan migrate --force
php .infra/seed.php

exec docker-php-entrypoint "$@"
