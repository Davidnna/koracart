FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates git unzip libzip-dev libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring exif pcntl bcmath gd intl zip opcache \
    && a2enmod rewrite headers \
    && printf '%s\n' '<IfModule mpm_prefork_module>' 'StartServers 2' 'MinSpareServers 1' 'MaxSpareServers 3' 'MaxRequestWorkers 10' 'MaxConnectionsPerChild 500' '</IfModule>' > /etc/apache2/mods-available/mpm_prefork.conf \
    && printf '%s\n' 'memory_limit=128M' 'upload_max_filesize=5M' 'post_max_size=6M' 'max_execution_time=60' > /usr/local/etc/php/conf.d/koracart-production.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '%s\\n' '<Directory /var/www/html/public>' '    AllowOverride All' '    Options FollowSymLinks' '    Require all granted' '</Directory>' > /etc/apache2/conf-available/koracart-public.conf \
    && a2enconf koracart-public

WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/koracart-entrypoint
RUN chmod +x /usr/local/bin/koracart-entrypoint

EXPOSE 10000
ENTRYPOINT ["koracart-entrypoint"]
CMD ["apache2-foreground"]
