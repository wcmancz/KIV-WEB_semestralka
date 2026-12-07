# Webová aplikace Zoo: PHP 8.3 + Apache. Databáze je v samostatném kontejneru (viz docker-compose.yml).
FROM php:8.3-apache

# Rozšíření pro PDO s MySQL (aplikace používá PDO) a Apache moduly.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# Apache musí číst .htaccess (uploads/.htaccess zakazuje spouštění skriptů v nahraných souborech).
COPY docker/apache.conf /etc/apache2/conf-available/zoo.conf
RUN a2enconf zoo

# Limity uploadu (aplikace povoluje fotky do 5 MB) a pražský čas.
COPY docker/php.ini /usr/local/etc/php/conf.d/zoo.ini

# Zdrojové kódy aplikace.
COPY . /var/www/html/

# Konfigurace pro Docker: přepíše app/config/config.class.php (databáze je na hostu "db", DEBUG vypnutý).
COPY docker/config.class.php /var/www/html/app/config/config.class.php

# Složka pro nahrané fotky musí být zapisovatelná pro Apache.
RUN mkdir -p /var/www/html/uploads/problemy \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80