FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    libpq-dev libzip-dev libonig-dev libxml2-dev unzip git \
    && docker-php-ext-install pdo pdo_pgsql mbstring zip xml bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

EXPOSE 8000

CMD php artisan package:discover --ansi && php artisan config:cache && php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000
