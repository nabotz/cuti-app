FROM php:8.4-apache-bookworm

RUN php -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("mbstring") && extension_loaded("fileinfo") ? 0 : 1);' \
    && sed -i 's@DocumentRoot /var/www/html@DocumentRoot /var/www/html/public@' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/\*:80>/*:8080>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY src/ src/
COPY public/ public/
COPY deploy/start.sh /usr/local/bin/cuti-start

ENV CUTI_DB_PATH=/var/lib/cuti/cuti.sqlite \
    CUTI_PUBLIC_DEMO=1
EXPOSE 8080
CMD ["sh", "/usr/local/bin/cuti-start"]
