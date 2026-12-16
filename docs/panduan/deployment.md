# Deployment Hosting Biasa

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

Panduan ini untuk hosting tanpa Node.js dan Docker. Server Proxmox milik klien memakai [docker.md](../docker.md).

## 1. Kebutuhan

- PHP 8.4, Composer, dan MySQL.
- Cron. Tanpa cron, Support Service dan email pengingat tidak berjalan.
- Queue worker dan Node.js **tidak** dibutuhkan. Aset Filament dibuat dengan PHP, dan email dikirim langsung.

Server staging Hostinger dipakai bersama project lain. Kerjakan hanya di folder `sanitra-staging`.

## 2. Setelah kode diperbarui

1. Pasang dependency:

```bash
composer install --no-dev --optimize-autoloader
```

2. Buat aset Filament. Foldernya tidak ikut Git:

```bash
php artisan filament:assets
```

3. Bila ada migration baru, pemilik project menjalankan:

```bash
php artisan migrate --force
```

4. Bersihkan cache:

```bash
php artisan optimize:clear
```

Pada pemasangan pertama, jalankan juga `php artisan storage:link`. Bila ada status atau izin baru, jalankan seedernya ([seeding.md](seeding.md)).

## 3. Cron

Buat lewat panel hosting (hPanel atau cPanel), bukan `crontab`:

```text
* * * * * /usr/bin/php /home/<user>/<folder-app>/artisan schedule:run >> /dev/null 2>&1
```

Daftar jadwal dan akibatnya bila tidak jalan ada di [log-dan-jadwal.md](../teknis/log-dan-jadwal.md) §2.

Bila hosting hanya mengizinkan cron tiap 5 menit, jadwal tetap jalan karena semua menitnya kelipatan 5.

## 4. Checklist production

**Konfigurasi**

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` memakai https.
- [ ] `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id`. Zona waktu menentukan tanggal LKH, periode, dan jadwal.
- [ ] `SANITRA_ALLOW_FUTURE_COMPLETION_DATE` kosong atau `false`. Nilai `true` hanya untuk uji manual.
- [ ] `SANITRA_VAT_RATE` terisi sesuai tarif yang dipakai.
- [ ] `LOG_STACK=daily` dan `LOG_DAILY_DAYS=14`, supaya log Laravel tidak membesar terus.
- [ ] SMTP kantor terpasang, dan satu email uji sudah sampai.
- [ ] Cron aktif, dan `php artisan schedule:list` menampilkan 6 jadwal.
- [ ] Batas upload PHP lebih dari 10 MB.
- [ ] Folder `storage` bisa ditulis.

**Data**

- [ ] Database production terpisah dari staging. Per 16 Desember 2026 database production **belum dibuat**; buat kosong lalu `php artisan migrate --force` dari 37 migration hasil perapian ([migration-squash.md](../teknis/migration-squash.md)), lalu seeder master sesuai [seeding.md](seeding.md).
- [ ] Seeder E2E dan transaksi contoh tidak dijalankan.
- [ ] Semua akun contoh diganti password-nya atau dinonaktifkan.
- [ ] Data asli terisi: perusahaan beserta PIC, rekening, karyawan beserta email, klien, item, tahap, template termin, dan daftar pekerjaan IPAL.
- [ ] Hak akses dicek untuk setiap role, termasuk login akun Portal Client di `/portal`.

**Keamanan dan cadangan**

- [ ] HTTP dialihkan ke HTTPS.
- [ ] Backup harian mencakup database dan `storage/app`, dan pernah dicoba dipulihkan.

**Minggu pertama**

- [ ] Log Error dan `storage/logs/laravel.log` dicek setiap hari.
- [ ] Pada tanggal 1, periode Support Service aktif dan terminnya Siap Ditagih.
- [ ] Operator mencoba mengisi LKH dari HP di lokasi.

## 5. Jebakan

- **`config:cache` boleh di server, tetapi jangan di laptop.** Cache yang tertinggal pernah membuat test menulis ke MySQL ([testing-safety.md](../testing-safety.md)).
- **Setelah mengubah `.env` di server yang memakai cache**, jalankan `php artisan optimize:clear`.
