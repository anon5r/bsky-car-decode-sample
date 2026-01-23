FROM php:8.3-fpm-bookworm

# Install system dependencies
RUN apt update && apt upgrade -y && apt install -y \
    libzip-dev \
    unzip \
    git

# Install PHP extensions
RUN docker-php-ext-install zip

# Get latest Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app