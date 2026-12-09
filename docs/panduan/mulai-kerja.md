# Mulai Kerja

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

Panduan ini untuk developer dan agent yang akan mengubah kode.

## 1. Baca dulu

1. `CLAUDE.md` atau `AGENTS.md`, bagian **Project safety rules**.
2. [00-alur-umum.md](../modul/00-alur-umum.md).
3. Dokumen modul yang akan diubah, terutama bagian Aturan bisnis dan Jebakan.
4. [status.md](../status.md), untuk tahu apa yang masih terbuka.

## 2. Menjalankan di laptop

Kebutuhan: PHP 8.4, Composer, MySQL, dan Node.js (hanya untuk build aset dan E2E).

1. Jalankan `composer install` dan `npm install`.
2. Salin `.env.example` menjadi `.env`, lalu jalankan `php artisan key:generate`.
3. Di `.env`, atur koneksi MySQL dan `APP_LOCALE=id`. Bawaan contohnya SQLite dan bahasa Inggris.
4. Untuk database baru yang kosong, jalankan `php artisan migrate`, lalu isi data awal sesuai [seeding.md](seeding.md).
5. Jalankan `php artisan storage:link` dan `php artisan serve`, lalu buka `http://127.0.0.1:8000/dashboard`.

Periksa `php -v` sebelum memakai artisan. Di laptop pemilik project, PHP 8.4 ada di `/opt/homebrew/opt/php@8.4/bin/php`.

## 3. Yang boleh dijalankan agent

| Boleh | Hanya bila diminta | Dilarang |
| --- | --- | --- |
| `php artisan make:*`, `route:list`, `migrate:status` | `migrate`, `db:seed`, `shield:generate` untuk izin | `php artisan test`, `vendor/bin/phpunit`, `composer test` |
| Tinker yang hanya membaca | Tinker yang menulis data | `migrate:fresh`, `migrate:refresh`, `migrate:rollback`, `db:wipe` tanpa izin |
| `vendor/bin/pint --dirty --format agent`, `php -l` | Test E2E | `php artisan config:cache` di laptop |
| | Menambah atau mengubah dependency | `git push`, amend, rebase, reset tanpa diminta |

`composer test` masih ada di `composer.json` dan isinya `php artisan test`. Jangan dipakai. Alasannya ada di [testing-safety.md](../testing-safety.md).

## 4. Urutan mengubah fitur

1. Cari aturannya di dokumen modul, lalu buka lokasi kodenya.
2. Ubah aturan di service. Halaman Filament hanya memanggilnya.
3. Cek resource saudaranya dan pakai komponen yang sudah ada ([filament.md](../teknis/filament.md)).
4. Jalankan Pint bila mengubah PHP.
5. Perbarui dokumen modul di commit yang sama, termasuk baris **Dicek ke kode**.
6. Laporkan apa yang sudah dan belum diverifikasi, serta perintah database yang perlu dijalankan.

Keputusan bisnis yang terasa janggal ditanyakan ke pemilik project, jangan diubah diam-diam.

## 5. Git

- Perubahan kecil langsung di `main` atau branch yang sedang dipakai. Tidak perlu branch baru per tugas kecil.
- Pecah commit per bagian yang masuk akal.
- Pesan commit berbahasa Indonesia dengan awalan `feat:`, `fix:`, `docs:`, atau `test e2e:`.
- Bila ada agent lain di folder yang sama, tambahkan file satu per satu. Jangan memakai `git add -A`.
- Jangan commit `.env`, `.claude/launch.json`, isi `storage/`, atau hasil test.

## 6. Menulis dokumen

- Tulis hanya yang ada di kode atau keputusan yang tercatat. Bila alasannya tidak diketahui, tulis "alasan tidak tercatat".
- Status pekerjaan hanya ditulis di [status.md](../status.md).
- Jangan menulis kredensial, isi `.env`, atau data pribadi klien dan karyawan.
- `docs/task` dan `docs/riwayat` adalah catatan masa lalu. Jangan dijadikan acuan perilaku aplikasi.
