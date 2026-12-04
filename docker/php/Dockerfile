ARG PHP_SURUM=8.3
FROM php:${PHP_SURUM}-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql exif opcache \
 && a2enmod rewrite headers expires \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php/siteler.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/yerel.ini /usr/local/etc/php/conf.d/zz-yerel.ini
RUN printf 'Listen 8001\n' > /etc/apache2/ports.conf \
 && echo 'ServerName localhost' >> /etc/apache2/apache2.conf
