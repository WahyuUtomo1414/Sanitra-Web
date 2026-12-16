# Deployment Hosting Biasa

> **Dicek ke kode:** 17 Desember 2026. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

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

## 5. Langkah go live

Urutan untuk server production pertama. Database production belum ada per 16 Desember 2026. Perintah yang mengubah database dijalankan pemilik project.

### 5.1 Database dan folder

1. Buat database kosong dan user khusus lewat panel hosting. User itu hanya punya akses ke database ini, bukan database staging.

```sql
CREATE DATABASE sanitra_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Clone repository ke folder baru, terpisah dari `sanitra-staging`.
3. Salin `.env.example` menjadi `.env`, isi sesuai §4 Konfigurasi, lalu jalankan `php artisan key:generate`. Jangan menyalin `.env` staging: `APP_KEY` production harus baru.
4. Jalankan langkah §2 (composer, `filament:assets`, `optimize:clear`) dan `php artisan storage:link`.

### 5.2 Skema dan data master

```bash
php artisan migrate --force
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
php artisan db:seed --class=SanitraMasterSeeder --force --no-interaction
```

Jangan jalankan seeder Demo, E2E, atau Sample ([seeding.md](seeding.md) §2).

### 5.3 Akun dan data contoh yang harus diganti

`SanitraMasterSeeder` membuat akun dan data contoh. Password akun contoh seragam dan tertulis di kode, jadi semuanya harus diganti sebelum aplikasi dibuka.

| Data contoh | Dari seeder | Tindakan |
| --- | --- | --- |
| `super@gmail.com` (Super Admin) | `UserSeeder` | Ganti email dan password. Super Admin tetap bisa masuk walau karyawannya nonaktif, jadi akun ini tidak bisa dimatikan lewat karyawan |
| `marketing@`, `finance@`, `admin@`, `ppic@`, `teknis@`, `teknis.konstruksi@`, `teknis.ss@`, `operator@`, `supervisor@gmail.com` | `UserSeeder` | Nonaktifkan karyawannya (akun ikut tertolak saat login) atau hapus akunnya, lalu buat akun asli per orang |
| 11 karyawan contoh (Owner, Marketing, Finance, Admin, PPIC, 3 Teknis, Supervisor, 2 Operator) | `EmployeeSeeder` | Ganti dengan karyawan asli. **Semua memakai satu email contoh**, padahal email pengingat dikirim ke email karyawan |
| Rekening bank | `BankAccountSeeder` | Ganti dengan rekening resmi; nonaktifkan yang contoh |
| Item dan satuan | `ItemSeeder` | Cocokkan dengan daftar item resmi |
| Tipe project berakhiran "(Uji)" | `ProjectSeeder` | Nonaktifkan |
| Klien | `ClientSeeder` | Dari sumber publik; pertahankan hanya yang memang klien, lengkapi kontaknya |
| Nama perusahaan Support Service | `CompanySeeder` | Nama masih sementara; ganti dengan nama resmi beserta PIC dan alamat |
| Template termin, tahap, daftar pekerjaan IPAL, template BAST | `TermSeeder`, `ProjectSeeder`, `ServiceChecklistSeeder`, `BastSeeder` | Minta klien memeriksa isinya |

Cara cepat memeriksa akun yang masih memakai email contoh (akun asli berakhiran Gmail ikut tampil):

```bash
php artisan tinker --execute 'echo App\Models\User::query()->where("email", "like", "%@gmail.com")->pluck("email")->implode(PHP_EOL);'
```

### 5.4 Sebelum dibuka ke pengguna

- [ ] Semua item §4 tercentang.
- [ ] Login dengan setiap role asli dan cek menu yang tampil ([hak-akses.md](../teknis/hak-akses.md)).
- [ ] Satu alur uji kecil per kategori project di production, lalu hapus atau batalkan datanya. Atau uji di staging dengan data yang sama.
- [ ] Backup pertama dibuat setelah data master asli terisi.

## 6. Jebakan

- **`config:cache` boleh di server, tetapi jangan di laptop.** Cache yang tertinggal pernah membuat test menulis ke MySQL ([testing-safety.md](../testing-safety.md)).
- **Setelah mengubah `.env` di server yang memakai cache**, jalankan `php artisan optimize:clear`.
