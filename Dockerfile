FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
COPY packages ./packages
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.4-fpm-alpine
WORKDIR /var/www/html

RUN apk add --no-cache bash curl git icu-dev libpq-dev oniguruma-dev postgresql-client unzip \
    && docker-php-ext-install intl pdo_pgsql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

RUN chmod -R ug+rwx storage bootstrap/cache

CMD ["php-fpm"]
