FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libwebp-dev libzip-dev zip unzip \
    libmagickwand-dev --no-install-recommends \
    && rm -rf /var/lib/apt/lists/*

RUN pecl install imagick \
    && docker-php-ext-enable imagick \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd zip

RUN chown -R www-data:www-data /var/www/html && \
    chmod 755 /var/www/html

RUN mkdir -p /var/www/html/raw /var/www/html/output && \
    chown -R www-data:www-data /var/www/html/raw /var/www/html/output && \
    chmod 750 /var/www/html/raw /var/www/html/output
