FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql

# Enable the rewrite module — required for .htaccess-based routing to do anything at all.
RUN a2enmod rewrite

# Allow .htaccess to actually override Apache's default behavior in the web root.
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

EXPOSE 80