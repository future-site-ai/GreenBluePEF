# GreenBluePEF image: PHP 8.3 + Apache. Front-end libraries are committed in public/vendor (no Node build).
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip git \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/greenbluepef.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
ENV APP_ENV=prod COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
 && APP_SECRET=build php bin/console cache:warmup \
 && mkdir -p public/uploads/cards public/uploads/materials public/uploads/deleted \
 && chown -R www-data:www-data var public/uploads

COPY docker/entrypoint.sh /usr/local/bin/greenbluepef-entrypoint
RUN chmod +x /usr/local/bin/greenbluepef-entrypoint

ENTRYPOINT ["greenbluepef-entrypoint"]
CMD ["apache2-foreground"]
