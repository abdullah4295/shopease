FROM php:8.3-apache

# Install system dependencies, SSL CA certificates (for TiDB Cloud), and PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring gd \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure storage & upload directories are writable by Apache
RUN mkdir -p /var/www/html/storage/logs /var/www/html/storage/backups /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/assets/uploads \
    && chmod -R 755 /var/www/html/storage /var/www/html/assets/uploads

# Configure Apache to listen on Render's dynamic $PORT (defaults to 80)
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
