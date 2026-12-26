# Imagem do Laravel (PHP-FPM). O alvo "vite" acrescenta o Node, porque o
# plugin do Wayfinder executa `php artisan` durante o desenvolvimento (ADR 7).
FROM php:8.5-fpm AS app

# Extensões: pdo_mysql (MySQL), pcntl (Horizon), bcmath (dinheiro),
# intl (formatação), zip (Composer), redis (filas, pelo cliente phpredis),
# gd com JPEG, PNG e WebP (foto de perfil) e exif (orientação das fotos).
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev \
        libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql pcntl bcmath intl zip gd exif \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# O usuário www-data recebe o UID e o GID de quem desenvolve, para que os
# arquivos criados no contêiner (vendor, logs, cache) pertençam a essa pessoa.
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g "${GID}" www-data \
    && mkdir -p /var/www/.composer /var/www/.npm \
    && chown -R www-data:www-data /var/www

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html
USER www-data

FROM app AS vite

COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
USER root
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
USER www-data
