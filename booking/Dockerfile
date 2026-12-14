FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && printf '%s\n' '<Directory /var/www/html>' '    AllowOverride FileInfo' '</Directory>' \
        > /etc/apache2/conf-available/site-overrides.conf \
    && a2enconf site-overrides
