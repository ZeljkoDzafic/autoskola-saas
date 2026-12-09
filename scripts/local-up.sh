#!/bin/sh
set -eu

cd "$(dirname "$0")/.."

if [ ! -f platform/.env ]; then
    cp platform/.env.example platform/.env
fi

mkdir -p platform/bootstrap/cache platform/storage/framework/cache/data \
    platform/storage/framework/sessions platform/storage/framework/views \
    platform/storage/app/private platform/storage/logs

docker compose up -d --wait postgres redis
docker compose up -d --build app
docker compose exec -T app composer install --no-interaction --prefer-dist

if ! grep -Eq '^APP_KEY=.+$' platform/.env; then
    docker compose exec -T app php artisan key:generate
fi

docker compose exec -T app php artisan migrate --no-interaction
docker compose up -d --no-build --wait --wait-timeout 180
