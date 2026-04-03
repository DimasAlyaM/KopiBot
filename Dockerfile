# Dockerfile for Laravel (KopiBot)
FROM php:8.1-fpm

# Pasang dependency system
RUN apt-get update && apt-get install -y \
    build-essential \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    sqlite3 \
    libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql pdo_sqlite zip intl bcmath xml mbstring

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy source
COPY . /app

# Buat direktori SQLite dan storage
RUN mkdir -p /app/database && touch /app/database/database.sqlite \
    && mkdir -p storage/framework/{sessions,views,cache} \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /app/database

# Install dependencies PHP
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Setup environment
RUN cp .env.example .env && php artisan key:generate --force

# Laravel migrations (jika sudah tersedia DB provider)
RUN php artisan migrate --force || true

EXPOSE 8080

CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}"]
