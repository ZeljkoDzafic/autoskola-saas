# syntax=docker/dockerfile:1
FROM docker.io/library/php:8.4-frankenphp AS base

RUN apt-get update && apt-get install -y \
    libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libxml2-dev \
    curl git unzip zip icu-devtools libicu-dev libssh2-1-dev libssl-dev \
    && docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
    && docker-php-ext-install pdo_pgsql pgsql bcmath zip gd intl opcache pcntl \
    && pecl install redis && docker-php-ext-enable redis \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:lts /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV APP_PRODUCTION_BOOT=false

RUN composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader

EXPOSE 80

FROM base AS assets
RUN apt-get update && apt-get install -y nodejs npm && apt-get clean
RUN npm install && npm run build

FROM base
COPY --from=assets /app/public/build ./public/build

ENTRYPOINT ["frankenphp", "php-server", "-l", "0.0.0.0", "-p", "80", "-r", "/app/public"]
