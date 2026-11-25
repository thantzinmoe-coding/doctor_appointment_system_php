ARG BASE_IMAGE=php:8.2-apache
FROM ${BASE_IMAGE}

# Install system dependencies, CA certificates (Aiven/Redis/Cloudinary/Brevo TLS), and PHP extensions
RUN (command -v unzip >/dev/null 2>&1 && command -v git >/dev/null 2>&1 && [ -f /etc/ssl/certs/ca-certificates.crt ] || \
    (apt-get update && apt-get install -y --no-install-recommends ca-certificates git unzip && rm -rf /var/lib/apt/lists/*)) \
    && (php -m | grep -q mysqli && php -m | grep -q pdo_mysql || docker-php-ext-install mysqli pdo pdo_mysql) \
    && a2enmod rewrite

# mod_php requires exactly one MPM (prefork); disable event/worker to avoid
# "AH00534: More than one MPM loaded" on Railway
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork

# Ensure Composer is available
RUN command -v composer >/dev/null 2>&1 || \
    (curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer)

# Use production PHP settings with custom overrides for DAS
RUN cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY docker/php.ini /usr/local/etc/php/conf.d/das.ini

# Configure Apache for /DAS/ routing and isolated public/ webroot
COPY docker/apache-das.conf /etc/apache2/conf-available/das.conf
RUN a2enconf das

# Redirect root / to /DAS/Home and clean any legacy /var/www/html/DAS directory
RUN rm -rf /var/www/html/DAS \
    && printf '<?php\nheader("Location: /DAS/Home");\nexit;\n' > /var/www/html/index.php

WORKDIR /var/www/das

# Clean any prior application files before copying refactored modular monolith source
RUN find /var/www/das -mindepth 1 -delete

# Copy application source (including vendor/ if present) and build optimized PSR-4 autoloader
COPY . .
RUN if [ ! -f vendor/phpmailer/phpmailer/src/PHPMailer.php ]; then \
        composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist; \
    fi \
    && composer dump-autoload --optimize --no-interaction

# Install dynamic-PORT entrypoint for Railway and local Docker
COPY docker/entrypoint.sh /usr/local/bin/das-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/das-entrypoint.sh \
    && chmod +x /usr/local/bin/das-entrypoint.sh

# Remove build-only docker config directory and set writable permissions for runtime uploads
RUN rm -rf /var/www/das/docker \
    && mkdir -p /var/www/das/public/uploads \
    && chown -R www-data:www-data /var/www/das/public/uploads \
    && chmod -R 775 /var/www/das/public/uploads

EXPOSE 80
CMD ["/usr/local/bin/das-entrypoint.sh"]
