#!/bin/sh
# Dijalankan setiap container app, queue, dan scheduler start.
# Migrasi TIDAK dijalankan otomatis: pemilik project menjalankannya sendiri (lihat docs/docker.md).
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY kosong. Isi APP_KEY di file .env lingkungan ini (lihat docs/docker.md)." >&2
    exit 1
fi

# Cache config/route/event ada di bootstrap/cache milik container sendiri (bukan volume bersama).
php artisan config:cache
php artisan route:cache
php artisan event:cache
php artisan filament:optimize

# Cache view disimpan di volume storage yang dipakai bersama; cukup dibuat oleh container app.
if [ "$1" = "php-fpm" ]; then
    php artisan view:cache
fi

exec "$@"
