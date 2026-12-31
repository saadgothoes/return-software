# Image for container hosts such as Render. The database is external PostgreSQL.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM php:8.4-apache
# Apache's own /icons/ alias is emptied below: it hides public/icons (the app logo).
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev unzip \
    && docker-php-ext-install pdo_pgsql zip opcache \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && : > /etc/apache2/mods-available/alias.conf \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=12M\npost_max_size=14M\n' > "$PHP_INI_DIR/conf.d/uploads.ini" \
    && sed -i 's|/var/www/html|/var/www/html/public|; s|:80>|:${PORT}>|' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|^Listen 80$|Listen ${PORT}|' /etc/apache2/ports.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\nServerName localhost\n' > /etc/apache2/conf-enabled/app.conf

ENV PORT=10000 \
    APP_NAME="Stock & Returns" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_TIMEZONE=Asia/Karachi \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=pgsql \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/apache-limits.conf /etc/apache2/conf-enabled/zz-limits.conf
# Caches that do not depend on the host's settings are built now, so a sleeping server wakes faster.
RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan event:cache && php artisan route:cache && php artisan view:cache \
    && chown -R www-data:www-data storage bootstrap/cache

CMD ["sh", "docker/start.sh"]
