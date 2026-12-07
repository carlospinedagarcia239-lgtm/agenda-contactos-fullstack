FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html/

RUN mkdir -p api/uploads/contactos api/uploads/usuarios \
    && chown -R www-data:www-data api/uploads \
    && chmod -R 775 api/uploads

CMD port="${PORT:-8080}"; \
    sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf; \
    sed -i "s|<VirtualHost \*:80>|<VirtualHost *:${port}>|" /etc/apache2/sites-available/000-default.conf; \
    exec apache2-foreground
