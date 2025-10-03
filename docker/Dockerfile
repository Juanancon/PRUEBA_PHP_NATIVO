FROM php:8.1-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libzip-dev

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Enable Apache modules
RUN a2enmod rewrite headers setenvif

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html

# Copy Apache configuration
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf

# Install dependencies
RUN composer install --no-interaction --optimize-autoloader

# Create required directories
RUN mkdir -p /var/www/html/logs /var/www/html/cache

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Expose port 80
EXPOSE 80

# Start Apache
CMD ["apache2-foreground"]
