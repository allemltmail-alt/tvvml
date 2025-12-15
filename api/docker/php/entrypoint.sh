#!/usr/bin/env sh
set -e

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
  cp .env.example .env
fi

if [ ! -f vendor/autoload.php ] && [ -f composer.json ]; then
  composer install --no-interaction --prefer-dist
fi

if [ -f artisan ]; then
  if [ -z "${APP_KEY:-}" ]; then
    php artisan key:generate --force || true
  fi

  php artisan config:clear || true
  php artisan route:clear || true
  php artisan view:clear || true
fi

mkdir -p storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

exec "$@"
