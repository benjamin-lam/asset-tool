FROM php:8.2-apache

# Installiere Abhängigkeiten für GD
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd

# Berechtigungen für Ubuntu Host-Mounts anpassen
RUN chown -R www-data:www-data /var/www/html
