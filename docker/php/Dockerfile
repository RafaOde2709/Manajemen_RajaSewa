FROM php:8.2-apache

# Install system dependencies required by CodeIgniter 4 (intl, mbstring, zip, opcache)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-install -j$(nproc) intl mysqli pdo_mysql zip opcache \
    && a2enmod rewrite deflate expires headers \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Set timezone to Asia/Makassar (WITA) and configure PHP OPcache
RUN echo "date.timezone = Asia/Makassar" > /usr/local/etc/php/conf.d/timezone.ini \
    && printf "opcache.enable=1\nopcache.memory_consumption=128\nopcache.interned_strings_buffer=16\nopcache.max_accelerated_files=10000\nopcache.revalidate_freq=2\nopcache.validate_timestamps=1\n" > /usr/local/etc/php/conf.d/opcache.ini

# Configure Apache DocumentRoot to CodeIgniter 4 public directory
COPY docker/php/000-default.conf /etc/apache2/sites-available/000-default.conf

# Include Composer inside container
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP production dependencies (cached layer)
COPY composer.json composer.lock /var/www/html/
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy application source code for standalone deployment (Railway)
COPY . /var/www/html
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p writable/cache writable/debugbar writable/logs writable/session writable/uploads \
    && chown -R www-data:www-data /var/www/html/writable \
    && chmod -R 775 /var/www/html/writable

# Entrypoint: dynamic $PORT, writable perms, and optional auto-migrate/seed on Railway
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
