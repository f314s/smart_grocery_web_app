FROM php:8.3-apache

# Set working directory
WORKDIR /var/www/html

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    libzip-dev \
    libicu-dev \
    ca-certificates \
    gnupg \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions required by Laravel + MySQL
RUN docker-php-ext-install pdo_mysql mysqli zip intl

# Install Node.js 20.x via NodeSource so the build is self-contained and
# reproducible. Mary UI needs Tailwind v4 + daisyUI compiled at build time,
# so `npm ci && npm run build` must run inside the image.
RUN mkdir -p /etc/apt/keyrings \
    && curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key \
        | gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg \
    && echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" \
        > /etc/apt/sources.list.d/nodesource.list \
    && apt-get update \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Configure Apache document root to Laravel's public directory
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Configure Apache to allow .htaccess overrides
RUN echo '<Directory ${APACHE_DOCUMENT_ROOT}>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy composer files first for layer caching
COPY composer.json composer.lock* /var/www/html/

# Install dependencies (if composer.json exists)
# COMPOSER_AUDIT=0 + --no-security-blocking disables advisory blocking so the
# build succeeds for hobby use. Revisit before any production deploy.
ENV COMPOSER_AUDIT=0
RUN if [ -f "composer.json" ]; then \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-security-blocking; \
    fi

# Copy package.json + package-lock.json first for npm install layer caching.
COPY package.json package-lock.json* /var/www/html/

# Install JS deps. `npm ci` requires a lockfile; fall back to `npm install`
# for first-time builds or when the lockfile is missing.
RUN if [ -f "package-lock.json" ]; then \
        npm ci --no-audit --no-fund; \
    else \
        npm install --no-audit --no-fund; \
    fi

# Copy the rest of the application
COPY . /var/www/html

# Build Tailwind v4 + daisyUI assets into public/build/.
RUN if [ -f "package.json" ]; then \
        npm run build; \
    fi

# Generate autoload (if vendor exists)
RUN if [ -d "vendor" ]; then \
    composer dump-autoload --optimize || true; \
    fi

# Set proper permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache

# Copy entrypoint that ensures writable dirs + runs migrations on boot
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Expose port 80
EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]