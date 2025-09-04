FROM php:8.1-apache

# Instalar extensiones necesarias
RUN docker-php-ext-install openssl

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Configurar Apache
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Copiar archivos del desafío
COPY index.php /var/www/html/
COPY challenge.txt /var/www/html/
COPY generate_challenge.php /var/www/html/

# Crear archivo de rate limiting con permisos
RUN touch /var/www/html/rate_limit.json && chmod 666 /var/www/html/rate_limit.json

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html/
RUN chmod -R 755 /var/www/html/

# Exponer puerto 80
EXPOSE 80

# Comando por defecto
CMD ["apache2-foreground"]
