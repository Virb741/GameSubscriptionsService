FROM php:8.3-fpm-alpine

RUN apk update && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
    && apk add --no-cache libpq \
    && docker-php-ext-install pdo pdo_pgsql \
    && apk del .build-deps