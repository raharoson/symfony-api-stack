# =============================================================================
# Dockerfile — PHP 8.3-FPM pour Symfony 7 / API Platform 3
#
# Multi-stage build :
#   builder → installe les dépendances Composer (image avec outils)
#   prod    → image finale allégée (sans Composer, sans outils de build)
# =============================================================================

# ── Stage 1 : builder ────────────────────────────────────────────────────────
FROM php:8.3-fpm-alpine AS builder

WORKDIR /var/www/html

# Dépendances système nécessaires à la compilation des extensions
RUN apk add --no-cache \
    git \
    unzip \
    curl \
    libpq-dev \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    rabbitmq-c-dev \
    linux-headers \
    autoconf \
    g++ \
    make

# Extensions PHP
RUN docker-php-ext-install \
        pdo \
        pdo_pgsql \
        intl \
        bcmath \
        zip \
        opcache \
    && pecl install redis \
    && pecl install amqp \
    && pecl install xdebug \
    && docker-php-ext-enable redis amqp xdebug

# Composer (copié depuis l'image officielle)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copie du code source (composer.json peut ne pas encore exister sur un projet neuf)
COPY . .

# Installation des dépendances + autoloader optimisé (ignoré si pas de composer.json)
RUN if [ -f composer.json ]; then \
        composer install \
            --no-dev \
            --no-scripts \
            --no-autoloader \
            --prefer-dist \
            --no-interaction \
        && composer dump-autoload --optimize --no-dev --classmap-authoritative; \
    fi

# ── Stage 2 : prod ───────────────────────────────────────────────────────────
FROM php:8.3-fpm-alpine AS prod

WORKDIR /var/www/html

# Dépendances runtime uniquement (pas de compilateurs)
RUN apk add --no-cache \
    libpq \
    icu-libs \
    libzip \
    oniguruma \
    rabbitmq-c

# Copie des extensions compilées depuis builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Réactivation des extensions (les .so sont là, mais la config doit être relue)
RUN docker-php-ext-enable \
    pdo_pgsql \
    intl \
    bcmath \
    zip \
    opcache \
    redis \
    amqp 2>/dev/null; true

# Configuration PHP pour la production
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

# Copie de l'application compilée (vendor + code)
COPY --from=builder /var/www/html /var/www/html

# Permissions : www-data doit pouvoir écrire dans var/ (créé si absent)
RUN mkdir -p /var/www/html/var && chown -R www-data:www-data /var/www/html/var

EXPOSE 9000
CMD ["php-fpm"]
