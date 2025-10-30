FROM php:8.4-fpm

RUN apt-get update && apt-get install -y \
    git curl libpng-dev libonig-dev libxml2-dev zip unzip \
    default-mysql-client libzip-dev

RUN docker-php-ext-install \
    pdo_mysql mbstring exif pcntl bcmath gd sockets zip

# Установка Redis через PECL без указания версии
RUN pecl install redis && docker-php-ext-enable redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN usermod -u 1000 www-data && groupmod -g 1000 www-data
WORKDIR /app
RUN chown -R www-data:www-data /app
USER www-data