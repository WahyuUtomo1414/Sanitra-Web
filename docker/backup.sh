#!/bin/sh
# Backup harian satu lingkungan Sanitra: dump database + arsip file upload (volume storage).
# Jalankan dari folder lingkungan (yang berisi compose.yaml dan .env), mis. lewat cron VM:
#   30 1 * * * cd /opt/sanitra/production && ./docker/backup.sh >> /var/log/sanitra-backup.log 2>&1
# ENV_FILE=<file> untuk memakai file env selain .env (mis. uji di laptop).
# Hasil: /opt/sanitra/backups/<COMPOSE_PROJECT_NAME>/<tanggal>/ ; disimpan BACKUP_KEEP_DAYS hari (default 14).
set -eu

cd "$(dirname "$0")/.."
ENV_FILE=${ENV_FILE:-.env}
PROJECT=$(grep -E '^COMPOSE_PROJECT_NAME=' "$ENV_FILE" | cut -d= -f2)
dc() { docker compose --env-file "$ENV_FILE" "$@"; }
BACKUP_ROOT=${BACKUP_ROOT:-/opt/sanitra/backups}
KEEP_DAYS=${BACKUP_KEEP_DAYS:-14}
STAMP=$(date +%Y-%m-%d_%H%M)
TARGET="$BACKUP_ROOT/$PROJECT/$STAMP"

mkdir -p "$TARGET"

# Database: --single-transaction agar konsisten tanpa mengunci tabel.
dc exec -T db sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --routines --triggers "$MYSQL_DATABASE"' \
    | gzip > "$TARGET/database.sql.gz"

# File upload (dokumen, foto LKH, bukti bayar, BAST, dll.).
dc exec -T app tar -C /var/www/html/storage -czf - app > "$TARGET/storage-app.tar.gz"

find "$BACKUP_ROOT/$PROJECT" -mindepth 1 -maxdepth 1 -type d -mtime +"$KEEP_DAYS" -exec rm -rf {} +

echo "$(date '+%F %T') backup $PROJECT selesai: $(du -sh "$TARGET" | cut -f1) di $TARGET"
