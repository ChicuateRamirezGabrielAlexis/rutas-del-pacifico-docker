# Usar una imagen base oficial de Debian
FROM debian:13
FROM php:8.2.7-apache

# Evitar interacciones durante la instalación de paquetes
ARG DEBIAN_FRONTEND=noninteractive

# Actualizar e instalar paquetes (sin poner "RUN" dentro)
RUN apt-get update && apt-get install -y --no-install-recommends \
    sudo \
    cron \
    proftpd-basic \
    openssl \
    apache2 \
    python3 \
    certbot \
    python3-certbot-apache \
    python3-acme \
    python3-josepy \
    python3-cryptography \
    libzip-dev \
    samba \
    nano \
    && rm -rf /var/lib/apt/lists/* \
  && apt-get clean

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Copiar archivo de configuración de Samba
COPY smb.conf /etc/samba/smb.conf

# Copiar archivos de configuración si es necesario
COPY php.ini /usr/local/etc/php/

# Configuración personalizada de MySQL
COPY my.cnf /etc/mysql/conf.d/my.cnf
RUN chmod 644 /etc/mysql/conf.d/my.cnf

# Copiar configuraciones
COPY proftpd.conf /etc/proftpd/proftpd.conf
COPY ftpusers /etc/proftpd/ftpusers
COPY users.conf /etc/sftp/users.conf

#- - - - - - - - - - 
#Errores dentro del FTP
#Solución inmediata en el host (obligatoria)

# Corregir propietarios y permisos seguros:
RUN chown root:root /etc/proftpd/proftpd.conf
RUN chown root:root /etc/proftpd/ftpusers

# config: legible por todos, escritura solo root
RUN chmod 0644 /etc/proftpd/proftpd.conf

# credenciales: solo root puede leer/escribir
RUN chmod 0600 /etc/proftpd/ftpusers

# Instalar las extenciones
# para conectarse a MySQL, agregamos  mysqli
RUN docker-php-ext-install zip
RUN docker-php-ext-install mysqli

# Instalar pdo si se ocupa PHP PDO
RUN docker-php-ext-install pdo
RUN docker-php-ext-install pdo_mysql

# ejecutamos el comando docker-php-ext-enable para activar mysqli
RUN docker-php-ext-enable zip
RUN docker-php-ext-enable mysqli
RUN docker-php-ext-enable pdo
RUN docker-php-ext-enable pdo_mysql

# Habilitar los módulos necesarios
RUN a2enmod userdir
RUN a2enmod rewrite
RUN a2enmod headers
RUN a2enmod ssl

# Crear un usuario de ejemplo (user1)
RUN useradd -m debian
RUN useradd -m debian01
RUN useradd -m debian02

# Crear el directorio public_html para el usuario
RUN mkdir -p /home/debian/public_html
RUN mkdir -p /home/debian01/public_html
RUN mkdir -p /home/debian02/public_html

# Cambiar permisos para que Apache pueda leer los archivos
RUN chown -R debian:debian /home/debian/public_html && chmod -R 777 /home/debian/public_html
RUN chown -R debian01:debian01 /home/debian01/public_html && chmod -R 777 /home/debian01/public_html
RUN chown -R debian02:debian02 /home/debian02/public_html && chmod -R 777 /home/debian02/public_html

# Crear directorios para los logs del VirtualHost
RUN mkdir -p /var/log/apache2/debian
RUN mkdir -p /var/log/apache2/debian01
RUN mkdir -p /var/log/apache2/debian02

# Configurar un VirtualHost para el servidor Público y páginas de Profesores
COPY debian.fimaz.net.conf /etc/apache2/sites-available/debian.fimaz.net.conf
COPY debian01.fimaz.net.conf /etc/apache2/sites-available/debian01.fimaz.net.conf
COPY debian02.fimaz.net.conf /etc/apache2/sites-available/debian02.fimaz.net.conf

# Habilitar los sitios
RUN a2ensite debian.fimaz.net.conf
RUN a2ensite debian01.fimaz.net.conf
RUN a2ensite debian02.fimaz.net.conf

# Deshabilitar el sitio por defecto de Apache
RUN a2dissite 000-default.conf

# Exponer el puerto 80 y 443 para el servidor web
EXPOSE 21 80 443 445 5000 5001 5002 30000-30009

# Comando para iniciar Apache en primer plano
CMD ["/bin/bash", "-c", "\
service smbd start && \
proftpd -n -c /etc/proftpd/proftpd.conf & \
apachectl -D FOREGROUND"]
