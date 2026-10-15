#!/bin/sh
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

# Wait for MySQL, then bring the schema up to date.
until php artisan migrate --force; do
    echo "Waiting for the database..."
    sleep 3
done

php artisan filament:assets >/dev/null 2>&1 || true

# PHP's built-in server directly: `artisan serve` would drop the container's DB_* settings
# from its worker process and fall back to whatever .env says.
cd public
exec php -S 0.0.0.0:8020 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
