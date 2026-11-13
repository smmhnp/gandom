FROM php:8.5.12-fpm

# --------------------- set mirror ---------------------
# RUN rm -f /etc/apt/sources.list.d/* && \
#     echo 'deb http://debian.mobinhost.com/debian trixie main' > /etc/apt/sources.list

# --------------------- install tools ---------------------
RUN apt-get update --allow-insecure-repositories || true && \
    apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    nano \
    net-tools \
    iputils-ping \
    traceroute\
    --ignore-missing \
    --allow-unauthenticated \
    --no-install-recommends \
    && apt-get clean

# --------------------- install tools ---------------------
RUN apt-get update --allow-insecure-repositories || true && \
    apt-get install -y \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libicu-dev \
    --ignore-missing \
    --allow-unauthenticated \
    --no-install-recommends \
    && apt-get clean

# --------------------- install extensions ---------------------
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# --------------------- install composer ---------------------
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# --------------------- install node and npm ---------------------
COPY --from=node:26.12.1 /usr/local/bin /usr/local/bin
COPY --from=node:26.12.1 /usr/local/lib/node_modules /usr/local/lib/node_modules

# --------------------- install nginx ---------------------
RUN apt-get update && apt-get install -y \
    nginx \
    supervisor \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction 
RUN npm i && npm run prod

RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]





