#!/bin/sh
set -e
cd /var/www/html

# db.php se negeneruje z repozitáře; v Dockeru ho vytvoříme z example,
# údaje se berou z environment proměnných (DB_HOST, DB_NAME, ...).
if [ ! -f db.php ]; then
  cp db.example.php db.php
fi

# Počkej na databázi a při prvním startu spusť migrace 000-060.
php docker/install.php

# Simulace běží i bez prohlížeče (vypnout: TICK_LOOP=0).
if [ "${TICK_LOOP:-1}" = "1" ]; then
  php docker/tick_loop.php >/tmp/tick_loop.log 2>&1 &
fi

exec "$@"
