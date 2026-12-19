
FROM php:8.3-cli

# Installer les outils de compilation et Composer
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    $PHPIZE_DEPS \
    && pecl install grpc \
    && docker-php-ext-enable grpc \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

# gRPC est maintenant installé : plus besoin d'ignorer cette extension.
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --optimize-autoloader

COPY . .

ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t public public/index.php"]
