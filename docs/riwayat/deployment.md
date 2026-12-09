# Deployment — Hosting Biasa (tanpa Node.js)

> **Arsip, bukan acuan.** Digantikan [deployment.md](../panduan/deployment.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Tanggal:** 21 November 2026

Server staging dan production memakai hosting biasa (shared hosting / cPanel) **tanpa Node.js**. Aplikasi dirancang supaya tetap jalan dengan syarat itu.
Server Proxmox milik klien memakai Docker: lihat [docker.md](../docker.md).

## 1. Kenapa tidak perlu Node di server

| Bagian | Cara jalan | Butuh Node di server? |
| --- | --- | --- |
| Panel Filament (`/dashboard`) termasuk chart (Chart.js) | Aset bawaan Filament di `public/js/filament` dan `public/css/filament`, dibuat oleh perintah PHP `php artisan filament:assets` | Tidak |
| Tema Sanitra | CSS di `resources/views/filament/hooks/admin-theme.blade.php` (render hook), bukan tema Vite | Tidak |
| PDF (DomPDF) | PHP murni; grafik di PDF digambar sebagai SVG dari PHP | Tidak |
| Email | Sinkron, tanpa queue worker | Tidak |
| `welcome.blade.php` (halaman bawaan Laravel, di luar panel) | Memakai `@vite` | Hanya saat build, di laptop |

Aturan untuk fitur baru:

- **Jangan menambah framework frontend** (Vue, React) atau tema Filament berbasis Vite. Halaman kustom memakai Livewire, Alpine (bawaan Filament), Blade, dan Tailwind dari Filament.
- Grafik memakai Filament `ChartWidget` (Chart.js bawaan Filament), bukan library chart baru.
- Bila suatu saat butuh aset Vite, build di laptop (`npm run build`) lalu upload `public/build`. Node hanya untuk build, tidak untuk aplikasi berjalan.

## 2. Langkah setelah upload / `git pull` di server

`public/js/filament`, `public/css/filament`, dan `public/build` ada di `.gitignore`, jadi harus dibuat ulang di server:

```sh
composer install --no-dev --optimize-autoloader
php artisan filament:assets
php artisan storage:link        # sekali saja
php artisan migrate --force     # hanya bila ada migration baru, dijalankan pemilik project
php artisan optimize:clear
```

Cara lain untuk `filament:assets`: jalankan di laptop lalu upload kedua folder itu.

## 3. Catatan keamanan

- Di server production/staging, `php artisan config:cache` boleh dipakai. **Di laptop development jangan**, karena config cache basi pernah membuat test menulis ke MySQL lokal ([testing-safety.md](../testing-safety.md)).
- Jangan menjalankan `php artisan test` di server mana pun.
- Scheduler **wajib** jalan lewat cron hosting (lihat §4). Queue worker tidak dibutuhkan: semua email dikirim
  langsung dan Unduh Excel tidak memakai antrean.

## 4. Scheduler (cron)

Support Service, pengingat invoice, dan pembersihan file bergantung pada jadwal berikut (`routes/console.php`):

| Jadwal | Perintah | Akibat bila tidak jalan |
| --- | --- | --- |
| 00:10 tiap hari | `service:activate-periods` | Periode bulan baru tidak aktif, termin bulan itu tidak Siap Ditagih, LKH bulan baru tidak bisa diisi |
| 07:00 tiap hari | `service:renewal-reminders` | Email pengingat perpanjangan kontrak ke Marketing tidak terkirim |
| 07:00 tiap hari | `invoice:due-reminders` | Email ringkasan invoice belum lunas yang jatuh tempo ≤ 3 hari lagi atau sudah lewat ke Finance tidak terkirim |
| 00:00 tiap hari | `filament-excel:prune` | File hasil Unduh Excel menumpuk di storage |
| 00:00 tiap Minggu | `error-log:prune --days=60` | Tabel log error terus membesar |

Di hosting biasa, cron dibuat lewat panel (hPanel: Advanced → Cron Jobs, cPanel: Cron Jobs), bukan `crontab`:

```sh
* * * * * /usr/bin/php /home/<user>/<folder-app>/artisan schedule:run >> /dev/null 2>&1
```

Bila paket hosting hanya mengizinkan tiap 5 menit, itu masih aman. Cek dengan `php artisan schedule:list`. Ketiga perintah
bisa dijalankan manual lewat SSH, hasilnya "N periode layanan diaktifkan" / "Pengingat dikirim untuk N kontrak" /
"Pengingat jatuh tempo dikirim untuk N invoice"; 0 berarti
memang belum ada yang jatuh tempo.

## 5. Checklist go-live production

Ditulis 5 Desember 2026 dari hasil uji staging.

**Server dan konfigurasi**
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` sesuai domain (https).
- [ ] `APP_TIMEZONE=Asia/Jakarta` (dipakai untuk batas LKH 3 hari, tanggal periode, dan jadwal).
- [ ] `MAIL_MAILER=smtp` dengan akun email kantor; kirim satu email uji dan pastikan sampai (bukan masuk spam).
- [ ] Cron `schedule:run` aktif (§4) dan `php artisan schedule:list` menampilkan 5 jadwal.
- [ ] Batas upload PHP (`upload_max_filesize`, `post_max_size`) minimal 10 MB: laporan bertanda tangan maksimal 10 MB, Excel 5 MB.
- [ ] `php artisan storage:link` sudah dijalankan dan folder `storage` bisa ditulis.
- [ ] Langkah §2 selesai, termasuk `migrate --force` dan `optimize:clear`.

**Data**
- [ ] Database production terpisah dari staging; seeder E2E (`E2eSupportServiceSeeder`, `E2eKonstruksiRingkasSeeder`) **tidak** dijalankan.
- [ ] Akun seed bawaan (password `12345678`) diganti password kuat atau dinonaktifkan; tiap karyawan memakai akun sendiri.
- [ ] Data master asli diisi: perusahaan, rekening bank, karyawan (email Marketing valid untuk pengingat), klien, item,
      template termin, daftar pekerjaan IPAL.
- [ ] Role dan hak akses dicek per jabatan (Super Admin, Admin, Marketing, Finance, Teknis, PPIC, Supervisor, Operator).

**Keamanan dan cadangan**
- [ ] Backup database harian otomatis dari panel hosting, dan sudah pernah dicoba dipulihkan.
- [ ] Backup folder `storage/app` (bukti bayar, BAST, laporan bertanda tangan) ikut dijadwalkan.
- [ ] HTTPS aktif dan HTTP dialihkan ke HTTPS.

**Pemantauan minggu pertama**
- [ ] Cek `storage/logs/laravel.log` dan menu Log Error tiap hari.
- [ ] Tanggal 1 bulan berikutnya: pastikan periode Support Service aktif otomatis dan termin bulan itu Siap Ditagih.
- [ ] Operator mencoba isi LKH dari HP di lokasi (sinyal lemah, upload foto).
