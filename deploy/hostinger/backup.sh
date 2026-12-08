#!/bin/bash
# Daily MySQL dump, kept for 7 days. The dumps contain password hashes: keep them private.
# Cron (as root):  17 3 * * * /opt/sales-tracker/deploy/hostinger/backup.sh
set -euo pipefail

cd "$(dirname "$0")/../.."
DEST=/var/backups/sales-tracker
mkdir -p "$DEST"
umask 077

OUT="$DEST/SalesDB-$(date +%F).sql.gz"
docker compose exec -T db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction SalesDB' | gzip > "$OUT.tmp"
mv "$OUT.tmp" "$OUT"

find "$DEST" -name 'SalesDB-*.sql.gz' -mtime +7 -delete
echo "Backup written: $OUT"
