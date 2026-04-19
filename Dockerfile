FROM php:8.1-apache

# Enable mysqli extension
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copy all project files into web root
COPY . /var/www/html/

# Rename main file to index.php so Apache serves it by default
RUN cp /var/www/html/Assignment10.php /var/www/html/index.php

# Allow .htaccess overrides
RUN a2enmod rewrite

EXPOSE 80
