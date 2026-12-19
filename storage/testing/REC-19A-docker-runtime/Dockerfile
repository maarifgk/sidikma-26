FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libicu-dev libzip-dev libpng-dev libonig-dev libxml2-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install bcmath exif gd intl mbstring mysqli opcache pcntl pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
CMD ["sh", "-lc", "php artisan migrate --seed --force && php artisan serve --host=0.0.0.0 --port=8000"]
