# Dev/CI image for Scrumwala (PHP 8.6 + Laravel 13). NOT for production.
# Versions: ADR 0002 / specs/001-platform-upgrade/research.md (R2). Digests pinned; Renovate bumps them.
# The 8.6 official image no longer bundles mbstring (Laravel requires it): built here with libonig.
FROM php:8.6.0-apache@sha256:17e914da4f48db2a395f3a9e69206cd311b2d8dfdebc802477a31a69a246ecff

RUN apt-get update -qq \
 && apt-get install -y -qq --no-install-recommends libzip-dev libonig-dev unzip \
 && docker-php-ext-install mbstring pdo_mysql zip \
 && a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.3@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
