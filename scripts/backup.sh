#!/usr/bin/env bash
set -euo pipefail

DATE=$(date +%F_%H-%M-%S)
OUT_DIR=${1:-./backups}
mkdir -p "$OUT_DIR/db" "$OUT_DIR/storage"

if [ -f .env ]; then
  set -a; source .env; set +a
fi

DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=${DB_PORT:-3306}
DB_DATABASE=${DB_DATABASE:-}
DB_USERNAME=${DB_USERNAME:-}
DB_PASSWORD=${DB_PASSWORD:-}

if [ -n "$DB_DATABASE" ]; then
  mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" > "$OUT_DIR/db/db-$DATE.sql"
  echo "DB backup: $OUT_DIR/db/db-$DATE.sql"
else
  echo "DB_DATABASE not set; skipping DB backup"
fi

tar -czf "$OUT_DIR/storage/storage-$DATE.tar.gz" -C storage app/public
echo "Storage backup: $OUT_DIR/storage/storage-$DATE.tar.gz"
