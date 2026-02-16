FROM php:8.2-fpm

# Install system dependencies and Node.js
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    procps \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql mysqli

# Configure PHP-FPM to listen on all interfaces (port 9001 to avoid conflicts)
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf

# Install healthcheck script
COPY docker/php/php-fpm-healthcheck /usr/local/bin/php-fpm-healthcheck
RUN chmod +x /usr/local/bin/php-fpm-healthcheck

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy dependency files first for layer caching
COPY composer.json composer.lock* ./
COPY package.json package-lock.json* ./

# Install PHP dependencies (include dev for local development)
RUN composer install --optimize-autoloader --no-interaction --no-scripts

# Install NPM dependencies and build assets
RUN npm ci --prefer-offline --no-audit

# Copy application code
COPY . .

# Build frontend assets at image build time
RUN npm run build

# Copy and set up entrypoint script
RUN chmod +x /var/www/html/docker-entrypoint.sh

# Set permissions
RUN chown -R www-data:www-data /var/www/html

# Expose PHP-FPM port
EXPOSE 9001

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
CMD ["php-fpm", "-F"]
