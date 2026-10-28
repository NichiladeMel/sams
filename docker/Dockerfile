FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql

# Enable the rewrite module — required for .htaccess-based routing to do anything at all.
RUN a2enmod rewrite

# Allow .htaccess to actually override Apache's default behavior in the web root.
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

ENV APACHE_DOCUMENT_ROOT=/var/www/sams/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

EXPOSE 80