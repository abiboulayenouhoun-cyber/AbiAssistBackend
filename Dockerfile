
FROM php:8.3-cli

# Installer les outils nécessaires
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copier les fichiers Composer
COPY composer.json composer.lock ./

# Installer les dépendances
RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --optimize-autoloader \
    --ignore-platform-req=ext-grpc

# Copier le backend
COPY . .

# Port Render
ENV PORT=10000
EXPOSE 10000

# Démarrer l'API
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t public public/index.php"]
