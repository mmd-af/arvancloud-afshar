ARG COMPOSER_VERSION=2-bin
ARG PHP_VERSION=8.5-fpm-bookworm
ARG NGINX_VERSION=stable-alpine

FROM composer/composer:${COMPOSER_VERSION} AS composer

FROM php:${PHP_VERSION} AS php

ARG USER_ID=1000
ARG GROUP_ID=1000

# curl and mbstring are already compiled into the official PHP image.
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    zip \
    unzip \
    postgresql-client \
    libpq-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    libzip-dev \
    libicu-dev \
 && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    exif \
    intl \
    pdo_pgsql \
    pgsql \
    pcntl \
    gd \
    zip \
 && pecl install redis \
 && docker-php-ext-enable redis

COPY --from=composer /composer /usr/bin/composer

RUN set -eux; \
    if ! getent group "${GROUP_ID}" >/dev/null; then \
        groupadd -g "${GROUP_ID}" arvancloud-afshar; \
    fi; \
    if ! getent passwd "${USER_ID}" >/dev/null; then \
        useradd -u "${USER_ID}" -g "${GROUP_ID}" -G www-data -m arvancloud-afshar; \
    fi; \
    mkdir -p /var/www/arvancloud-afshar; \
    chown -R "${USER_ID}:${GROUP_ID}" /var/www/arvancloud-afshar

USER ${USER_ID}:${GROUP_ID}

WORKDIR /var/www/arvancloud-afshar

FROM nginx:${NGINX_VERSION} AS nginx

COPY nginx.conf.template /etc/nginx/templates/default.conf.template
