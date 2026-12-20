FROM php:8.3-apache-bookworm AS php-base
WORKDIR /var/www/html
RUN a2enmod rewrite \
    && echo 'upload_max_filesize=10M\npost_max_size=12M\nexpose_php=Off\ndisplay_errors=Off' > /usr/local/etc/php/conf.d/demo.ini \
    && echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY deploy/railway/site.conf /etc/apache2/sites-available/000-default.conf

FROM php-base AS backend
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --no-progress
COPY artisan ./
COPY app/ app/
COPY bootstrap/app.php bootstrap/providers.php bootstrap/
COPY config/ config/
COPY database/migrations/ database/migrations/
COPY database/seeders/ database/seeders/
COPY database/factories/ database/factories/
COPY lang/ lang/
COPY public/index.php public/.htaccess public/robots.txt public/favicon.ico public/
COPY resources/views/ resources/views/
COPY routes/ routes/
COPY deploy/railway/start.sh deploy/railway/
RUN mkdir -p bootstrap/cache storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs \
    && composer dump-autoload --optimize --no-dev --no-scripts \
    && composer check-platform-reqs --no-dev \
    && php -r 'new PDO("sqlite::memory:");'

FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --include=dev --no-audit --no-fund
COPY vite.config.js ./
COPY resources/ resources/
COPY --from=backend /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views/ vendor/laravel/framework/src/Illuminate/Pagination/resources/views/
RUN npm run build

FROM php-base
COPY --from=backend /var/www/html/ ./
COPY --from=frontend /app/public/build/ public/build/
RUN chmod -R a+rX /var/www/html && chown -R www-data:www-data bootstrap/cache storage
ENV PORT=8080 APP_ENV=production APP_DEBUG=false APP_LOCALE=ru APP_FALLBACK_LOCALE=en \
    DB_CONNECTION=sqlite DB_DATABASE=/data/database.sqlite SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true CACHE_STORE=database LOG_CHANNEL=stderr MAIL_MAILER=array
EXPOSE 8080
CMD ["sh", "deploy/railway/start.sh"]
