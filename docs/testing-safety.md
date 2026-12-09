# Testing Safety — Lokal

> **Pembaruan 15 November 2026:** Semua file test PHPUnit sudah dihapus dari project (`tests/Feature`, `tests/Unit`, `tests/TestCase.php`, `phpunit.xml`); paket `phpunit/phpunit` tetap terpasang tetapi tidak dipakai. Test otomatis sekarang hanya E2E Playwright. Prosedur PHPUnit lama (preflight dan guard `TestCase`) sudah dihapus dari dokumen ini; yang tersisa adalah riwayat insiden dan aturan config cache, yang tetap berlaku untuk E2E.
>
> **Config cache basi sudah muncul tiga kali:** 11 Oktober (insiden PHPUnit), 6 November (E2E menembus MySQL), dan 21 November (ditemukan saat preflight, dibersihkan pemilik). Preflight §3.1 bukan formalitas.

**Status:** Wajib dibaca sebelum menjalankan test apa pun di mesin lokal.

## 1. Insiden 11 Oktober 2026 — rekap singkat

- `php artisan test --filter=QuotationFlowTest` dieksekusi beberapa kali di sesi debug `MoneyInput`.
- `phpunit.xml` memaksa `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:` via `<php><env .../></php>`, tetapi override ini **hanya efektif ketika Laravel membaca `env()` dari process environment**.
- `bootstrap/cache/config.php` ada (hasil `php artisan config:cache` sebelumnya) yang membekukan `database.default = 'mysql'` + `database = 'sanitra'`. Begitu config di-cache, Laravel mengabaikan env override dari phpunit.xml.
- Akibatnya, `LazilyRefreshDatabase` menjalankan `migrate:fresh` di MySQL `sanitra` live, bukan di SQLite in-memory. **Seluruh row domain hilang** (schema utuh, upload di `storage/app/*` juga utuh).
- Recovery: hapus `bootstrap/cache/config.php` → `php artisan config:clear` → `php artisan db:seed --class=SanitraMasterSeeder`. Master pulih; transaksi manual (quotation + items + termin yang dibuat lewat UI) tidak bisa dipulihkan.

## 1.1 Akar masalah sebenarnya: config cache, bukan PHPUnit

Penting dipahami supaya mitigasinya tidak salah sasaran: **yang menghancurkan data bukan PHPUnit, melainkan `bootstrap/cache/config.php`.** PHPUnit hanya kendaraannya (`LazilyRefreshDatabase` → `migrate:fresh`).

Buktinya ada di repo ini sendiri: **6 November 2026 akar masalah yang sama kambuh di Playwright/E2E**, bukan di `php artisan test`. Config cache basi bikin request HTTP dari browser menulis ke MySQL `sanitra` asli, dan beberapa record `E2E%` sempat terbentuk di sana sebelum ketahuan (rekap lengkap: `docs/riwayat/work/2026-11-06.md`, `docs/riwayat/testing/playwright-strategy.md` §2.1).

Kesimpulan yang harus dipegang:

- **Tidak ada jenis test yang otomatis aman.** Yang membuat aman adalah guard-nya, bukan tool-nya.
- Setiap jalur eksekusi test wajib punya guard sendiri. Jalur yang tersisa hanya E2E, dengan guard di `tests/e2e/start-server.sh` (§4.2).
- Begitu `bootstrap/cache/config.php` ada, SEMUA lapisan `.env*` gugur sekaligus.

## 1.2 Kebijakan proyek: testing otomatis = E2E saja

**Keputusan pengguna (8 November 2026): proyek ini tidak memakai unit test maupun feature test. Seluruh testing otomatis dilakukan lewat E2E Playwright.** Alasannya insiden §1 — pengguna tidak mau lagi ada jalur eksekusi test yang bisa menyentuh database aplikasi lewat `migrate:fresh`.

Konsekuensi yang harus diikuti:

- **Jangan membuat test PHPUnit** (folder `tests/Feature/` dan `tests/Unit/` sudah dihapus 15 November). Jangan pula menawarkannya sebagai solusi, termasuk saat ada aturan bisnis yang lebih "natural" diuji di level service.
- **Jangan menjalankan `php artisan test` atau `vendor/bin/phpunit`**, termasuk bila diminta lewat kebiasaan lama atau IDE. Tanpa `phpunit.xml` dan tanpa guard `TestCase`, tidak ada lagi yang mencegah perintah itu menyentuh MySQL.
- Semua coverage aturan bisnis ada di `tests/e2e/flows/` — lihat `docs/testing/business-flow-strategy.md`.

**Batas jujur dari kebijakan ini — satu aturan jadi tidak tertutup:**

**BR-02** ("`amount` termin dikunci saat SO dibuat dan tidak berubah walau grand total quotation sumber berubah") **tidak bisa diuji lewat E2E sama sekali.** Quotation berstatus `Disetujui` bersifat read-only di UI, jadi tidak ada cara memicu perubahan grand total dari browser. Ini gap yang diterima secara sadar — **jangan ditambal dengan test yang hanya membandingkan nilai statis lalu diberi nama seolah menguji BR-02.** Catat sebagai tidak tercakup, bukan sebagai lulus.

## 2. Aturan mutlak

- **Jangan menjalankan `php artisan test` atau `vendor/bin/phpunit`** (§1.2).
- Jalankan E2E hanya bila pengguna meminta, dan selalu lewat preflight §3.1.
- Jangan jalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `migrate:rollback` di koneksi default lokal tanpa izin pengguna.

## 3. Preflight

Prosedur preflight PHPUnit lama (cek koneksi lewat `tinker` lalu `php artisan test --filter`) dihapus bersama PHPUnit pada 15 November 2026.

### 3.1 Preflight sebelum run E2E

`start-server.sh` sudah membersihkan config cache sendiri (§4.2), tapi tetap periksa dulu, **berurutan**:

1. `ls bootstrap/cache/config.php` — kalau ada, **laporkan ke pengguna** dan minta izin `php artisan config:clear` (§6). Script akan menghapusnya otomatis, jadi keberadaannya berarti ada yang menjalankan `config:cache` di luar script — itu informasi yang pengguna perlu tahu.
2. Pastikan 4 guard di `start-server.sh` (§4.2) masih utuh, termasuk `--no-reload`.
3. Pastikan tidak ada proses lain di port 8011 (`lsof -i :8011`). `reuseExistingServer: false` mencegah suite menumpang server asing, tapi port bentrok bikin `webServer` gagal start dengan pesan yang menyesatkan.
4. Baru jalankan `npm run test:e2e`.

Setelah run, jangan percaya "passed" begitu saja kalau itu kali pertama test tersebut lulus — verifikasi `storage/logs/laravel.log` tidak menyebut `Connection: mysql`. Teknik diagnosis lengkap ada di `docs/riwayat/testing/playwright-strategy.md` §2.1.

## 4. Safeguard yang sudah terpasang

Guard aktif sekarang hanya §4.2. Guard PHPUnit di `tests/TestCase.php::setUp()` hilang bersama file itu pada 15 November 2026.

### 4.1 `.env.testing` (lapisan sekunder)

File ini masih ada di repo. Ia hanya terbaca bila `APP_ENV=testing` dan config tidak di-cache, jadi bukan pengaman utama. `start-server.sh` mengekspor koneksi SQLite-nya sendiri. Isinya:

```
APP_ENV=testing
APP_DEBUG=true
APP_KEY=... (sinkron dengan .env)
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
MAIL_MAILER=array
BCRYPT_ROUNDS=4
```

**Catatan penting:** `.env.testing` **tidak** efektif kalau `bootstrap/cache/config.php` ada — Laravel skip loading `.env*` sepenuhnya saat cache dipakai.

### 4.2 Guard di `tests/e2e/start-server.sh` — lapisan untuk E2E

Karena E2E sekarang satu-satunya jalur testing (§1.2), **script inilah satu-satunya hal yang berdiri antara `php artisan migrate` di dalamnya dan MySQL aplikasi.** Empat baris berikut adalah guard, bukan setup biasa — jangan diubah atau dihapus tanpa izin pengguna:

1. `rm -f bootstrap/cache/config.php` — mematikan akar masalah §1/§1.1 di awal tiap run.
2. `export APP_CONFIG_CACHE="/private/tmp/sanitra-e2e-config-${$}.php"` — config cache per-run, tidak pernah membaca file milik app asli.
3. `export DB_DATABASE="$(mktemp /private/tmp/sanitra-e2e-XXXXXX)"` — database SQLite baru tiap run, di luar project.
4. **Isolation check** (baris `php -r '…'` sebelum `migrate`) — memastikan `app()->environment() === 'testing'`, `config('database.default') === 'sqlite'`, dan path SQLite benar-benar sama dengan `DB_DATABASE`. Gagal → exit 1 **sebelum** satu perintah `migrate` pun jalan.

Ditambah `--no-reload` pada `php artisan serve`, yang bukan soal performa: tanpanya Laravel menghapus semua env var di atas dari proses yang benar-benar menangani HTTP request (lihat §1.1 dan `docs/riwayat/work/2026-11-06.md` poin 2). **Menghapus `--no-reload` = mengembalikan kondisi insiden 6 November.**

Kalau isolation check gagal, jangan diakali — laporkan ke pengguna sesuai §6.

## 5. Prosedur recovery kalau terjadi lagi

1. **Stop** semua test / command yang masih jalan.
2. Hapus config cache: `php artisan config:clear` lalu `rm -f bootstrap/cache/config.php`.
3. Reseed master data (idempotent):
   ```
   php artisan db:seed --class=SanitraMasterSeeder
   ```
4. Verifikasi: `php artisan tinker --execute 'echo \App\Models\MsStatus::where("active", true)->count();'` harus sama dengan jumlah case di enum yang didaftarkan `StatusSeeder` (per 21 November 2026: 29 status untuk 9 tipe; 31 status untuk 10 tipe setelah `StatusSeeder` paket Planning Konstruksi dijalankan). Angka `31` di catatan lama berasal dari sebelum refactor status.
5. Data transaksi manual (quotation/SO/invoice/payment yang dibuat lewat UI) tidak bisa dipulihkan dari seeder. User perlu input ulang. Upload file di `storage/app/public/*` dan `storage/app/private/*` biasanya aman karena di luar database.

## 6. Yang HARUS DILAPORKAN ke pengguna

- Setiap kali ada permintaan atau dorongan menjalankan `php artisan test` atau `phpunit`: tolak dan jelaskan §1.2.
- Setiap kali menemukan `bootstrap/cache/config.php`, informasikan user dan tanyakan apakah boleh di-clear sebelum lanjut.
- Setiap kali isolation check di `tests/e2e/start-server.sh` gagal (§4.2), atau salah satu guard di script itu ternyata sudah berubah/hilang.
- Setiap kali muncul kebutuhan yang terasa "lebih pas" diuji pakai feature/unit test. Jangan diam-diam membuatnya — §1.2 melarang; sampaikan batasannya ke pengguna dan biarkan pengguna yang memutuskan.
