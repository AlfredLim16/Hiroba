# Gumamit ng official PHP image na may Apache
FROM php:8.2-apache

# I-install ang PDO MySQL at GD extensions (para sa Aiven database at image uploads)
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql gd \
    && rm -rf /var/lib/apt/lists/*

# I-enable ang mod_rewrite ng Apache para gumana ang .htaccess (kung meron man)
RUN a2enmod rewrite

# Kopyahin ang lahat ng files mula sa iyong repo papunta sa web root ng Apache
COPY . /var/www/html/

# Palitan ang document root ng Apache para sa public/ folder ng Hiroba at i-enable ang .htaccess
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf
RUN sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
ENV APACHE_DOCUMENT_ROOT /var/www/html/public

# I-set ang tamang permissions para sa uploads folder
RUN chown -R www-data:www-data /var/www/html/public/uploads

# Expose port 80 (Render ang bahala sa port mapping)
EXPOSE 80

# Simulan ang Apache
CMD ["apache2-foreground"]