FROM node:24-bookworm-slim AS node
FROM php:8.5-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install -j2 pdo_pgsql pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

WORKDIR /app
COPY composer.json composer.lock package.json package-lock.json ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress \
    && npm ci --ignore-scripts

COPY . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-interaction \
    && npm run build \
    && ln -s /runtime/app.env .env

COPY docker/php.ini /usr/local/etc/php/conf.d/jobpilot.ini
