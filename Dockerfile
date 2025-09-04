FROM php:8.1-apache

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Configurar Apache para CTFd
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf
RUN echo "DirectoryIndex index.html index.php" >> /etc/apache2/apache2.conf

# Configurar variables de entorno para CTFd
ENV CTF_FLAG="CYBERLAB{p4dd1ng_0r4cl3_l4bubu}"
ENV CTF_CHALLENGE_NAME="Labubu Cifrado"
ENV CTF_DIFFICULTY="Medium-Hard"

# Copiar archivos del desafío
COPY index.php /var/www/html/
COPY index.html /var/www/html/
COPY challenge.txt /var/www/html/
COPY static/ /var/www/html/static/

# Crear archivo de rate limiting con permisos
RUN touch /var/www/html/rate_limit.json && chmod 666 /var/www/html/rate_limit.json

# Configurar permisos
RUN chown -R www-data:www-data /var/www/html/
RUN chmod -R 755 /var/www/html/

# Crear directorio para logs
RUN mkdir -p /var/log/ctf && chown www-data:www-data /var/log/ctf

# Exponer puerto 80
EXPOSE 80

# Comando por defecto
CMD ["apache2-foreground"]