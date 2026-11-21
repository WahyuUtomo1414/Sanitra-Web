# Deployment — Hosting Biasa (tanpa Node.js)

**Tanggal:** 21 November 2026

Server staging dan production memakai hosting biasa (shared hosting / cPanel) **tanpa Node.js**. Aplikasi dirancang supaya tetap jalan dengan syarat itu.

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

- Di server production/staging, `php artisan config:cache` boleh dipakai. **Di laptop development jangan**, karena config cache basi pernah membuat test menulis ke MySQL lokal ([testing-safety.md](testing-safety.md)).
- Jangan menjalankan `php artisan test` di server mana pun.
- Scheduler (bila nanti ada) memakai cron hosting yang memanggil `php artisan schedule:run` tiap menit.
