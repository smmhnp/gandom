#!/bin/sh
set -e

cd /var/www

if [ ! -f .env ]; then
    echo ".env not found, creating from .env.example ..."
    cp .env.example .env
    php artisan key:generate --force
    FIRST_RUN=1
else
    echo ".env already exists."
    FIRST_RUN=0
fi

echo "Waiting for database ..."
until php artisan db:show > /dev/null 2>&1; do
    echo "   database not ready, retrying in 3s ..."
    sleep 3
done

echo "Running migrations ..."
php artisan migrate --force

echo "Running seeders ..."
php artisan db:seed --force

exec "$@"