# EduKSX-Shop: ein Image für alle Rollen (web, worker, scheduler, vorbereiten; KONZEPT-PLATTFORM §6). Composer und Node bauen,
# PHP 8.5 mit Apache führt aus, nie als root. Basis-Images per Digest festgelegt; neue Stände schlägt Dependabot vor.
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS node

# ---------- PHP-Abhängigkeiten ----------
# Das Composer-Image bringt git und unzip mit; die PHP-Version prüft das Laufzeit-Image
FROM composer AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# ---------- Oberfläche ----------
FROM php:8.5-cli@sha256:50449b46baf90d8009a86cfd34d166d89c9a1b04cb44450f9e736dd9bde541bb AS build
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app/vendor vendor
COPY . .
RUN mkdir -p storage/app storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction \
    && npm run build \
    && rm -rf node_modules .npmrc

# ---------- Laufzeit ----------
FROM php:8.6-apache@sha256:2d32fba858407e43fb6693f2c90054dede2f4277c74380910c4482f4091491ac AS app

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq5 libpq-dev \
    && docker-php-ext-install pdo_pgsql pcntl \
    && apt-get purge -y --auto-remove libpq-dev \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache.conf /etc/apache2/conf-available/zz-shop.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/shop.ini
# Port 8080 statt 80, weil der Benutzer www-data keinen Port unter 1024 öffnen darf
RUN a2enmod rewrite headers deflate \
    && a2enconf zz-shop \
    && a2disconf other-vhosts-access-log \
    && sed -ri 's!^Listen 80$!Listen 8080!' /etc/apache2/ports.conf \
    && sed -ri 's!\*:80>!*:8080>!; s!/var/www/html!/var/www/html/public!g; /CustomLog/d' /etc/apache2/sites-available/000-default.conf \
    && apache2ctl -t \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html
# Der Code gehört root und ist für die Anwendung nur lesbar; schreiben darf sie nur in diesen zwei Ordnern
COPY --from=build /app /var/www/html
RUN chown -R www-data:www-data storage bootstrap/cache \
    && php -r 'require "vendor/composer/platform_check.php";'
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/shop-entrypoint

ARG SHOP_BUILD=""
ENV SHOP_BUILD=$SHOP_BUILD \
    ROLLE=web \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    SESSION_ENCRYPT=true \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    DB_CONNECTION=pgsql

USER www-data
VOLUME /var/www/html/storage/app
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=60s --retries=4 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);'

ENTRYPOINT ["shop-entrypoint"]
