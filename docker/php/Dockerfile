FROM php:8.2-apache

# Install system dependencies required by CodeIgniter 4 (intl, mbstring, zip)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-install -j$(nproc) intl mysqli pdo_mysql zip \
    && a2enmod rewrite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Set timezone to Asia/Makassar (WITA)
RUN echo "date.timezone = Asia/Makassar" > /usr/local/etc/php/conf.d/timezone.ini

# Configure Apache DocumentRoot to CodeIgniter 4 public directory
COPY docker/php/000-default.conf /etc/apache2/sites-available/000-default.conf

# Include Composer inside container
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
