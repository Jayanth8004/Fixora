FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libonig-dev \
    && docker-php-ext-install pdo_mysql \
    && (php -m | grep -qi '^mbstring$' || docker-php-ext-install mbstring) \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY index.php logic.php view.php app.js style.css jquery.min.js ./
COPY database/schema-shared-host.sql /opt/fixora/schema-shared-host.sql

# Render sets $PORT dynamically at runtime; configure Apache to listen on it.
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
