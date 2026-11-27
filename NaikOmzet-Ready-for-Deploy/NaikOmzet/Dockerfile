# ---------- Build Vue/Vite assets ----------
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# ---------- Laravel + Apache runtime ----------
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libpq-dev libzip-dev libicu-dev libxml2-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring bcmath intl dom xml zip opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /app/public/build ./public/build
COPY deploy/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/start.sh /usr/local/bin/start-laravel

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && chmod +x /usr/local/bin/start-laravel \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwx storage bootstrap/cache

ENV PORT=10000
EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/start-laravel"]
