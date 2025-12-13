# Use the official PHP image
FROM php:8.3-apache

# 1. Prevent warnings
ENV DEBIAN_FRONTEND=noninteractive

# 2. Install system dependencies (ADDED libsqlite3-dev)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    libsqlite3-dev \
    zip \
    unzip \
    git \
    curl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 3. Install PHP Extensions (ADDED pdo_sqlite)
RUN docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd zip intl

# 4. Enable Apache Rewrite Module
RUN a2enmod rewrite

# 5. Set working directory
WORKDIR /var/www/html

# 6. Copy application code
COPY . .

# 7. Install Composer dependencies
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install --no-interaction --optimize-autoloader --no-dev

# 8. Set permissions for Laravel
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# 9. Configure Apache Document Root
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf

# 10. Allow .htaccess
RUN sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# 11. Configure Port 8080
RUN sed -s -i 's/80/8080/' /etc/apache2/ports.conf /etc/apache2/sites-available/*.conf
EXPOSE 8080

# --- NEW LINES START HERE ---

# 12. Copy Entrypoint Script
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# 13. Set Entrypoint
CMD ["/usr/local/bin/docker-entrypoint.sh"]