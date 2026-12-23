FROM node:26-alpine AS frontend-build

WORKDIR /app
RUN npm install --global pnpm@12.30.1
COPY package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile
COPY . .
RUN pnpm build && pnpm build:ssr

FROM node:26-alpine AS ssr
WORKDIR /app
ENV NODE_ENV=production
COPY --from=frontend-build /app/node_modules ./node_modules
COPY --from=frontend-build /app/storage/ssr ./storage/ssr
CMD ["node", "storage/ssr/ssr.js"]

FROM php:8.6-cli-alpine AS app

RUN apk add --no-cache libjpeg-turbo libpng freetype libwebp libwebpdemux libwebpmux \
        libwebpdecoder oniguruma curl postgresql-libs \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
        curl-dev freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev linux-headers oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" curl gd mbstring pdo_pgsql pcntl sockets \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .

RUN composer install --no-interaction --prefer-dist --no-progress \
    && vendor/bin/rr get-binary --no-config --no-interaction --location=/app \
    && composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader \
    && mkdir -p storage/cache storage/logs storage/public storage/queue storage/sessions storage/temp \
    && chown -R www-data:www-data /app

COPY --from=frontend-build /app/public/build ./public/build

USER www-data
EXPOSE 8080
CMD ["vendor/bin/marko", "rr:serve", "--config=.rr.yaml"]
