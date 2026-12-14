# ---------------------------------------------------------------------------
# Stage 1: Build React + Vite + TypeScript frontend
# ---------------------------------------------------------------------------
FROM node:22-alpine AS frontend-builder
WORKDIR /app/frontend
ARG VITE_API_BASE_URL=""
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
COPY frontend/package*.json ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi
COPY frontend/ ./
RUN npm run build

# ---------------------------------------------------------------------------
# Stage 2: PHP 8.2 + Apache Backend API Runtime (PostgreSQL + Redis + CORS)
# ---------------------------------------------------------------------------
FROM php:8.2-apache AS backend-runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git unzip libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork

RUN command -v composer >/dev/null 2>&1 || \
    (curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer)

RUN cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY docker/php.ini /usr/local/etc/php/conf.d/das.ini

COPY docker/apache-das.conf /etc/apache2/conf-available/das.conf
RUN a2enconf das

WORKDIR /var/www/das/backend
COPY backend/ ./
RUN if [ ! -f vendor/phpmailer/phpmailer/src/PHPMailer.php ]; then \
        composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist; \
    fi \
    && composer dump-autoload --optimize --no-interaction

RUN mkdir -p /var/www/das/frontend-dist \
    && printf '<!doctype html><html><body>DAS API Backend Running</body></html>\n' > /var/www/das/frontend-dist/index.html \
    && mkdir -p /var/www/das/backend/public/uploads \
    && chown -R www-data:www-data /var/www/das/backend/public/uploads \
    && chmod -R 775 /var/www/das/backend/public/uploads

COPY docker/entrypoint.sh /usr/local/bin/das-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/das-entrypoint.sh \
    && chmod +x /usr/local/bin/das-entrypoint.sh

EXPOSE 80
CMD ["/usr/local/bin/das-entrypoint.sh"]

# ---------------------------------------------------------------------------
# Stage 3: Single-Container Production Runtime (optional all-in-one image)
# ---------------------------------------------------------------------------
FROM backend-runtime AS production
COPY --from=frontend-builder /app/frontend/dist /var/www/das/frontend-dist
