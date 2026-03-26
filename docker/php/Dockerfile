FROM php:8.2-fpm-alpine

RUN apk add --no-cache shadow && \
    usermod -u 1000 www-data && \
    groupmod -g 1000 www-data

RUN apk add --no-cache \
    nginx \
    supervisor \
    nodejs \
    npm \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    curl

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        mysqli \
        gd \
        zip \
        mbstring \
        opcache

COPY docker/php/nginx.conf /etc/nginx/nginx.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/php/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/php/start.sh /usr/local/bin/start-app

COPY . /var/www/html

RUN cd /var/www/html && npm install --omit=dev

RUN mkdir -p /var/www/html/storage/logs \
             /var/www/html/storage/sessions \
             /var/www/html/storage/uploads/cases \
             /var/log/nginx \
             /var/log/php-fpm \
    && touch /var/www/html/storage/installed.lock \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod +x /usr/local/bin/start-app

RUN chown -R www-data:www-data /var/log/nginx

WORKDIR /var/www/html

EXPOSE 80 81

CMD ["/usr/local/bin/start-app"]
