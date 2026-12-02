FROM php:8.2-fpm-alpine

# O contato usa cURL/Formspree; o portal também precisa de PDO MySQL.
RUN apk add --no-cache curl-dev \
	&& docker-php-ext-install curl pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

# Instala o autoload e as dependências no build, sem depender de vendor no host.
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
