#!/bin/bash
set -e
cd /var/www/html

DATA_DIR="${DATA_DIR:-/config}"
DB_NAME="${DB_NAME:-dispecink_izs_msk}"
DB_USER="${DB_USER:-dispecink}"
export DB_NAME DB_USER

# db.php se negeneruje z repozitáře; v Dockeru ho vytvoříme z example,
# údaje se berou z environment proměnných (DB_HOST, DB_NAME, ...).
if [ ! -f db.php ]; then
  cp db.example.php db.php
fi

DB_PID=""
APACHE_PID=""

shutdown() {
  echo "Ukončuji kontejner..."
  if [ -n "$APACHE_PID" ]; then
    kill -TERM "$APACHE_PID" 2>/dev/null || true
  fi
  if [ -n "$DB_PID" ]; then
    mariadb-admin --socket=/run/mysqld/mysqld.sock -u root shutdown 2>/dev/null \
      || kill -TERM "$DB_PID" 2>/dev/null || true
  fi
  exit 0
}
trap shutdown TERM INT WINCH

case "${DB_HOST:-}" in
  ""|localhost|127.0.0.1|::1)
    # Vestavěná MariaDB v tomto kontejneru, data ve volume $DATA_DIR.
    export DB_HOST=127.0.0.1
    export DB_PORT="${DB_PORT:-3306}"

    # Heslo interní DB: z env, jinak vygenerované a uložené ve volume.
    if [ -z "${DB_PASS:-}" ]; then
      if [ -f "$DATA_DIR/.db_pass" ]; then
        DB_PASS="$(cat "$DATA_DIR/.db_pass")"
      else
        DB_PASS="$(head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n')"
        mkdir -p "$DATA_DIR"
        printf '%s' "$DB_PASS" > "$DATA_DIR/.db_pass"
        chmod 600 "$DATA_DIR/.db_pass"
      fi
      export DB_PASS
    fi

    mkdir -p "$DATA_DIR/mysql" /run/mysqld
    chown -R mysql:mysql "$DATA_DIR/mysql" /run/mysqld
    chown mysql:mysql "$DATA_DIR" 2>/dev/null || true

    if [ ! -d "$DATA_DIR/mysql/mysql" ]; then
      echo "Inicializuji vestavěnou MariaDB v $DATA_DIR/mysql..."
      mariadb-install-db --user=mysql --datadir="$DATA_DIR/mysql" \
        --auth-root-authentication-method=socket --skip-test-db >/dev/null
    fi

    echo "Startuji vestavěnou MariaDB..."
    mariadbd --user=mysql --datadir="$DATA_DIR/mysql" \
      --socket=/run/mysqld/mysqld.sock --pid-file=/run/mysqld/mysqld.pid \
      --bind-address=127.0.0.1 --port="$DB_PORT" --skip-name-resolve &
    DB_PID=$!

    i=1
    while [ "$i" -le 60 ]; do
      if mariadb-admin --socket=/run/mysqld/mysqld.sock -u root ping >/dev/null 2>&1; then
        break
      fi
      if ! kill -0 "$DB_PID" 2>/dev/null; then
        echo "MariaDB se nepodařilo spustit." >&2
        exit 1
      fi
      i=$((i + 1))
      sleep 1
    done

    # Databáze a uživatel hry (idempotentní, heslo se srovná podle env/volume).
    case "$DB_NAME" in *[!A-Za-z0-9_]*) echo "Neplatný DB_NAME." >&2; exit 1;; esac
    case "$DB_USER" in *[!A-Za-z0-9_]*) echo "Neplatný DB_USER." >&2; exit 1;; esac
    SQL_PASS="$(printf '%s' "$DB_PASS" | sed "s/\\\\/\\\\\\\\/g; s/'/\\\\'/g")"
    mariadb --socket=/run/mysqld/mysqld.sock -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$SQL_PASS';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$SQL_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
    ;;
  *)
    # Externí databáze přes DB_HOST – vestavěná MariaDB se nespouští.
    export DB_HOST
    export DB_PORT="${DB_PORT:-3306}"
    echo "Používám externí databázi $DB_HOST:$DB_PORT."
    ;;
esac

# Počkej na databázi a při prvním startu spusť migrace.
php docker/install.php

# Simulace běží i bez prohlížeče (vypnout: TICK_LOOP=0).
if [ "${TICK_LOOP:-1}" = "1" ]; then
  php docker/tick_loop.php >/tmp/tick_loop.log 2>&1 &
fi

"$@" &
APACHE_PID=$!
set +e
wait "$APACHE_PID"
STATUS=$?
set -e
if [ -n "$DB_PID" ]; then
  mariadb-admin --socket=/run/mysqld/mysqld.sock -u root shutdown 2>/dev/null || true
fi
exit "$STATUS"
