#!/usr/bin/env bash
set -euo pipefail

# Simulasi Support Service satu tahun di SQLite sementara (tests/simulasi/support-service-setahun.php).
# Env sama dengan tests/e2e/start-server.sh: database lokal (MySQL) tidak pernah disentuh.
# Pemakaian: tests/simulasi/jalankan.sh [--serve]  (--serve: buka hasilnya di http://127.0.0.1:8012)
cd "$(dirname "$0")/../.."

export APP_ENV=testing
export APP_URL=http://127.0.0.1:8012
export APP_LOCALE=id
export APP_CONFIG_CACHE="/private/tmp/sanitra-simulasi-config-${$}.php"
export DB_CONNECTION=sqlite
export DB_DATABASE="${SIMULASI_DB:-$(mktemp /private/tmp/sanitra-simulasi-XXXXXX)}"
export SESSION_DRIVER=file
export CACHE_STORE=array
export QUEUE_CONNECTION=sync
export MAIL_MAILER=array
export SIMULASI_HASIL="${SIMULASI_HASIL:-/private/tmp/sanitra-simulasi-hasil.md}"

php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if ($app->environment() !== "testing" || config("database.default") !== "sqlite" || config("database.connections.sqlite.database") !== getenv("DB_DATABASE")) { fwrite(STDERR, "Isolasi database simulasi gagal.\n"); exit(1); }'
php artisan migrate --force --no-interaction
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction >/dev/null
php artisan db:seed --class=SanitraMasterSeeder --force --no-interaction
php -d memory_limit=1G artisan tinker --execute 'require base_path("tests/simulasi/support-service-setahun.php");'
echo "Database simulasi: ${DB_DATABASE}"
echo "Hasil: ${SIMULASI_HASIL}"

if [[ "${1:-}" == "--serve" ]]; then
  php artisan serve --host=127.0.0.1 --port=8012 --no-interaction --no-reload
fi
