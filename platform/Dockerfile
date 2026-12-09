FROM dunglas/frankenphp:php8.4 AS development

RUN install-php-extensions pdo_pgsql intl zip bcmath gd pcntl opcache redis
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1

CMD ["frankenphp", "php-server", "--listen", ":80", "--root", "/app/public"]

FROM development AS production

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/app/private storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction
