FROM php:8.3-apache

# Limites d'upload (modifiables au build : --build-arg UPLOAD_MAX=500M)
ARG UPLOAD_MAX=100M
RUN { \
        echo "upload_max_filesize = ${UPLOAD_MAX}"; \
        echo "post_max_size = ${UPLOAD_MAX}"; \
        echo "max_file_uploads = 50"; \
        echo "memory_limit = 256M"; \
        echo "max_execution_time = 300"; \
        echo "max_input_time = 300"; \
        echo "expose_php = Off"; \
    } > /usr/local/etc/php/conf.d/uploads.ini \
    && cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini

# Autorise les .htaccess (nécessaire pour protéger uploads/) et masque la version d'Apache
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && { echo "ServerTokens Prod"; echo "ServerSignature Off"; } > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening

WORKDIR /var/www/html

COPY index.php upload.php delete.php ./
COPY uploads/.htaccess uploads/.htaccess

RUN chown -R www-data:www-data uploads \
    && chmod 755 uploads

# Les fichiers envoyés persistent hors du conteneur
VOLUME /var/www/html/uploads

EXPOSE 80
