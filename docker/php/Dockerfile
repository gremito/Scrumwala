# Dev/CI image for the legacy Laravel 5.1 app. NOT for production.
# Laravel 5.1 + config/app.php cipher MCRYPT_RIJNDAEL_128 require PHP 7.0 + ext-mcrypt.
# Debian 9 (stretch) is EOL: apt uses archive.debian.org with expired signing keys,
# so packages are installed unauthenticated. Accepted risk for local/CI only
# (see docs/security/security-policy.md "Known accepted risks").
FROM php:7.0-apache@sha256:1d34b2e491a02ba7a8d26478132015e197a5ffea37f0a93b42621d11cfe042cc

RUN printf 'deb http://archive.debian.org/debian stretch main\ndeb http://archive.debian.org/debian-security stretch/updates main\n' > /etc/apt/sources.list \
 && apt-get -o Acquire::Check-Valid-Until=false update -qq \
 && apt-get install -y -qq --no-install-recommends --allow-unauthenticated libmcrypt-dev zlib1g-dev unzip \
 && docker-php-ext-install mcrypt pdo_mysql zip \
 && a2enmod rewrite \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
 && rm -rf /var/lib/apt/lists/*

# Composer 2.2 LTS is the last line supporting PHP 7.0 runtime.
COPY --from=composer:2.2@sha256:c1b3e584847dd991f702ddade38fe48a08f327431673a2eb1aa5b8999765aedf /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
