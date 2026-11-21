# Task 00 — Prasyarat

**Tujuan:** aplikasi mengenali tipe project Konstruksi lewat kategori, punya master workflow Konstruksi, dan punya saklar untuk paket addendum.

> Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.

## 1. Kategori tipe project [A]

- [x] Enum baru `app/Enums/ProjectCategory.php` (string): `Konsultan = 'konsultan'`, `Konstruksi = 'konstruksi'`, `SupportService = 'support_service'`, dengan `label()` (`'Konsultan'`, `'Konstruksi'`, `'Support Service'`).
- [x] Migration `add_category_to_ms_project_type_table`: kolom `category` `string(32)`, nullable, setelah `name`. Data lama: isi `konsultan` untuk tipe bernama `Konsultan` di dalam `up()`.
- [x] `MsProjectType`: cast `'category' => ProjectCategory::class`; helper `isConstruction(): bool`.
- [x] `TransProjectHd`: helper `isConstruction(): bool` (lewat `projectType`), dipakai semua service dan halaman. Jangan membandingkan nama tipe.
- [x] Form `MsProjectType`: `Select` kategori (wajib untuk data baru). Tabel dan infolist menampilkan kategori.
- [x] `docs/database.md` §4.5: dokumentasikan kolom baru.

## 2. Master workflow Konstruksi [A]

- [x] `database/seeders/ProjectSeeder.php`: tambah tipe `'Konstruksi'` dengan `category = konstruksi` dan 11 tahap dari [bisnis-type/konstruksi.md §3.1](../../bisnis-type/konstruksi.md), termasuk detail pekerjaan. Bobot ini disetujui sebagai nilai awal (21 November 2026); Sanitra mengubahnya lewat menu Master Workflow.
- [x] Pastikan tipe Konsultan juga diisi `category = konsultan` oleh seeder.
- [x] `'Kontraktor'` tetap di `OBSOLETE_TYPES` (nama lama); jangan dihidupkan lagi.
- [x] Total bobot 11 tahap = 100 (verifikasi dengan membaca ulang array).

## 3. Feature flag addendum [B][C]

> **Tidak dikerjakan** (lingkup lanjutan, tidak dikerjakan; item di bawah sengaja tidak dicentang). Planning dan Kurva S keluar dari kontrak ini (keputusan 21 November 2026). Bagian ini dipakai hanya bila project lanjutan disetujui.

- [ ] `config/sanitra.php`: tambah
  ```php
  'features' => [
      'construction_planning' => (bool) env('SANITRA_FEATURE_CONSTRUCTION_PLANNING', false),
  ],
  ```
- [ ] `.env.example`: tambah `SANITRA_FEATURE_CONSTRUCTION_PLANNING=false`. Jangan menyentuh `.env`.
- [ ] Satu helper agar tidak tersebar: `App\Support\Features::constructionPlanning(): bool`. Semua kode paket B dan C memanggil helper ini.

## Verifikasi

- `php -l` dan `vendor/bin/pint --dirty --format agent`.
- `php artisan migrate:status` menampilkan migration baru sebagai `Pending`.

Perintah database dijalankan pemilik project (urutan di [task/README.md](../README.md) bagian "Perintah database"), ditambah `php artisan db:seed --class=ProjectSeeder`.

## Selesai bila

Tipe Konstruksi tersedia dengan 11 tahap, kategori terbaca dari model, dan flag addendum bernilai `false` secara bawaan.
