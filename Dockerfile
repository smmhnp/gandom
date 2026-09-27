#ARG REG_DOCKER_ADDR
#FROM ${REG_DOCKER_ADDR}/laravel-nginx-tools:8.5 
#
#WORKDIR /var/www
#COPY . .
#
#RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
#    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache
#
#COPY docker/nginx.conf /etc/nginx/sites-available/default
#COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
#
#RUN composer install --no-dev --optimize-autoloader --no-interaction
#
#EXPOSE 80
#CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

FROM laravel-nginx-tools:8.5

WORKDIR /var/www
COPY . .

RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]








