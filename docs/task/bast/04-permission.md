# Task 04 — Permission BAST

**Tujuan:** mengatur hak akses BAST sesuai matriks SRS v2.0 bagian 3.14.

**Acuan:** [permision.md](../../permision.md), `database/seeders/RoleSeeder.php`, `config/filament-shield.php`.

## 1. Matriks izin

| Izin | super_admin | Teknis | Marketing | Finance |
| --- | --- | --- | --- | --- |
| `MsBastItem`, `MsBastTemplate`: `ViewAny`, `View` | ✓ | ✓ | – | – |
| `MsBastItem`, `MsBastTemplate`: `Create`, `Update`, `Delete`, `Restore`, `ForceDelete` | ✓ | – | – | – |
| `TransBastHd`: `ViewAny`, `View` | ✓ | ✓ | ✓ | ✓ |
| `TransBastHd`: `Create`, `Update`, `Delete` | ✓ | ✓ | – | – |
| `UploadSigned:TransBastHd` | ✓ | ✓ | – | – |

Mengisi butir dan mengunduh PDF mengikuti izin `Update:TransBastHd` dan `View:TransBastHd`.

## 2. Pekerjaan

- [x] `config/filament-shield.php` → `custom_permissions`: tambah `'UploadSigned:TransBastHd' => 'Unggah BAST Bertanda Tangan'`.
- [x] Buat policy saja, tanpa menulis permission ke database: `php artisan shield:generate --resource=MsBastItemResource,MsBastTemplateResource,TransBastHdResource --option=policies --panel=dashboard --no-interaction`. Bila perintah gagal atau ragu apakah ia menyentuh database, tulis policy manual dengan menyalin `app/Policies/MsItemCategoryPolicy.php`.
- [x] `RoleSeeder::ROLE_PERMISSIONS['Teknis']`: tambah `ViewAny` dan `View` untuk `MsBastItem` dan `MsBastTemplate`; `ViewAny`, `View`, `Create`, `Update`, `Delete`, `UploadSigned` untuk `TransBastHd`.
- [x] `RoleSeeder::ROLE_PERMISSIONS['Marketing']` dan `['Finance']`: tambah `ViewAny:TransBastHd` dan `View:TransBastHd`.
- [x] Pastikan aksi **Isi**, **Unggah Dokumen Bertanda Tangan**, **Hapus**, dan **Buat BAST** memakai `Gate::authorize()` di `visible()` dan di closure `action()`.

## 3. Dokumentasi

- [x] `docs/permision.md`: tambah izin BAST di inventaris tombol dan mapping role.

## Verifikasi

- Hitung di `RoleSeeder`: role Teknis punya tepat 10 izin yang memuat `Bast`. Seeder **tidak dijalankan agent**.
- `php -l` dan `vendor/bin/pint --dirty --format agent`.

## Selesai bila

Empat role melihat menu dan tombol BAST sesuai matriks, dan aksi ditolak di server bila dipanggil tanpa izin.

Aksi memakai otorisasi Filament untuk visibilitas dan pemeriksaan Gate di handler. Tautan Buat BAST menuju halaman create yang diperiksa policy. Shield membuat tiga policy dan nol permission.
