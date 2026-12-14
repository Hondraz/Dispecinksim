FROM php:8.3-apache

ENV TZ=Europe/Prague \
    DATA_DIR=/config \
    DB_HOST= \
    DB_NAME=dispecink_izs_msk \
    DB_USER=dispecink

# All-in-one image: hra (PHP/Apache) + vestavěná MariaDB v jednom kontejneru.
# Data databáze žijí ve volume /config. Externí DB jde použít nastavením
# DB_HOST na jiný host než localhost (pak se vestavěná MariaDB nespustí).
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client \
    && rm -rf /var/lib/apt/lists/* /var/lib/mysql/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && mkdir -p /config /run/mysqld \
    && chown mysql:mysql /config /run/mysqld

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && chown -R www-data:www-data /var/www/html

VOLUME ["/config"]
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1/api/pcr.php?action=me') === false ? 1 : 0);"
STOPSIGNAL SIGTERM
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
