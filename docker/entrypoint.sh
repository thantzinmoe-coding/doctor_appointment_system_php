#!/usr/bin/env sh
set -eu

PORT="${PORT:-80}"

# Guarantee exactly one Apache MPM (prefork, required by mod_php).
# Prevents "AH00534: More than one MPM loaded" on Railway.
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf \
      /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
if [ ! -e /etc/apache2/mods-enabled/mpm_prefork.load ]; then
    a2enmod mpm_prefork >/dev/null
fi

# Reconfigure Apache to bind Railway's dynamic $PORT (or default 80 locally)
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
