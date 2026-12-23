# Build the CSS and JavaScript. Node is not needed on the live site.
FROM node:24-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY . .
RUN npm run build

# Install the PHP packages without the developer tools.
FROM composer:2 AS vendor
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-scripts --optimize-autoloader --no-interaction

FROM php:8.5-apache
WORKDIR /var/www/html

# Only public/ may be reachable from the web. Render expects port 10000.
RUN a2enmod rewrite \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's!/var/www/html!/var/www/html/public!; s!\*:80!*:10000!' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's!^Listen 80$!Listen 10000!' /etc/apache2/ports.conf

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

EXPOSE 10000

# Settings are cached at start because Render provides them only then.
CMD ["sh", "-c", "php artisan optimize && chown -R www-data:www-data storage bootstrap/cache && exec apache2-foreground"]
