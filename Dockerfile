FROM php:8.2-apache

# System-Abhängigkeiten inkl. ImageMagick & Ghostscript (für SVG)
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libwebp-dev libzip-dev zip unzip \
    libmagickwand-dev --no-install-recommends \
    && rm -rf /var/lib/apt/lists/*

# Imagick via PECL installieren und aktivieren
RUN pecl install imagick \
    && docker-php-ext-enable imagick \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd zip

RUN chown -R www-data:www-data /var/www/html
