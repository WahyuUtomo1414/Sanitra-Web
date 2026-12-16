# 01 — Struktur Data

Fondasi semua task berikutnya: kolom akun portal di `users`, role `Client`, dan relasi model. Belum ada panel atau halaman baru. Acuan: README §3.1, P2, P6.

## Tujuan

Satu user bisa ditandai sebagai akun portal milik satu klien, bisa dinonaktifkan tanpa dihapus, dan punya role `Client` yang tidak memberi izin apa pun di panel `dashboard`.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| Migration `users` (lihat §1) | Kolom `client_id`, `active` |
| `app/Enums/RoleName.php` | `case Client = 'Client';` |
| `database/seeders/RoleSeeder.php` | Buat role `Client` tanpa permission |
| `app/Models/User.php` | Fillable, cast `active`, relasi `client()`, helper `isPortalUser()` |
| `app/Models/MsClient.php` | Relasi `portalUsers(): HasMany` |
| `database/factories/UserFactory.php` | State `portal(MsClient $client)` untuk seeder dan E2E |
| `docs/diagram/erd.md`, `docs/teknis/database.md` | Kolom baru |

## 1. Migration

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `client_id` | `foreignId` ke `ms_client`, nullable, index, `restrictOnDelete` | Hanya untuk akun portal |
| `active` | boolean, bawaan `true` | Hanya dipakai akun portal (README §3.1) |

Cara menulis migration mengikuti [database.md §6](../../teknis/database.md) yang berlaku saat task ini dikerjakan. Perapian migration (66 → 37 file) masih di branch `refactor/optimize-code` (dulu `claude/unruffled-fermi-3ea8a6`) dan belum di-merge per 15 Des 2026; di-merge ke `main` 16 Des 2026:

| Kondisi saat dikerjakan | Cara |
| --- | --- |
| Perapian **sudah** di-merge ke `main` | Kolom dilebur ke `0001_01_01_000000_create_users_table.php`, mengikuti aturan baru di [migration-squash.md](../../teknis/migration-squash.md) (file ini ikut datang bersama branch perapian) |
| Perapian **belum** di-merge | Migration baru `..._add_client_portal_columns_to_users_table.php`, `down()` menghapus FK lalu kolom |

**Hati-hati dengan cara pertama:** database yang sudah jalan (lokal, staging, production) tidak menjalankan ulang file create, sehingga kolomnya tidak akan muncul di sana. Sebelum melebur, tanyakan pemilik project apakah semua database itu akan dibuat ulang. Bila tidak, tetap pakai migration baru. FK `client_id` ke `ms_client` harus dipasang di file yang dijalankan setelah `create_ms_client_table` (pola sama dengan `users.employee_id` di migration-squash.md).

Aturan "satu user tidak boleh punya `employee_id` dan `client_id` sekaligus" dijaga di service (task 04), bukan check constraint, karena SQLite E2E dan MySQL berbeda dukungannya.

`migrate` dijalankan pemilik project; agent tidak menjalankannya di MySQL lokal.

## 2. Role `Client`

- Tambah `RoleName::Client`. Cek semua `match`/`switch` atas `RoleName` (mis. label role, `ProjectCompanyScope::ALL_COMPANY_ROLES`) agar case baru tidak membuat error atau ikut daftar role internal.
- `RoleSeeder` membuat role dengan guard `web`, **tanpa permission**. Shield (`config/filament-shield.php`) tidak boleh memberinya permission otomatis.
- Form User internal (`app/Filament/Resources/Users/Schemas/UserForm.php`) tidak menampilkan `Client` di pilihan role; akun portal hanya dibuat dari task 04.

## 3. Model

- `User`: tambah `client_id`, `active` ke `#[Fillable]`, cast `active` → `boolean`, `client(): BelongsTo`, `isPortalUser(): bool` (`client_id !== null`).
- `MsClient`: `portalUsers(): HasMany` ke `User` lewat `client_id`.

## Selesai bila

- Migration ditulis sesuai §1 dan pemilik project menjalankan `migrate`; `migrate:status` bersih.
- `php artisan db:seed --class=RoleSeeder` (oleh pemilik project) membuat role `Client` tanpa permission.
- Halaman User, Klien, dan project internal tetap terbuka tanpa error; role `Client` tidak muncul di form User.
- ERD dan database.md diperbarui.

## Cara uji

- `php -l` dan `vendor/bin/pint --dirty --format agent` pada file yang disentuh.
- `php artisan migrate:status` dan `tinker` baca saja: `Schema::getColumnListing('users')` memuat `client_id`, `active`.
- Server E2E (`tests/e2e/start-server.sh`, SQLite) bisa start: membuktikan migration jalan dari nol. Jangan `migrate:fresh` di MySQL lokal.

## Hasil (15 Desember 2026)

- Migration baru `2026_12_15_003228_add_client_portal_columns_to_users_table.php` (cara kedua di §1, karena perapian belum di-merge dan database lokal/staging sudah berjalan). `client_id` FK `ms_client` `restrictOnDelete`, `active` bawaan `true`.
- `RoleName::Client`; `RoleSeeder` membuat role `Client` tanpa permission.
- `User`: fillable `client_id`, `active`, cast `active`, relasi `client()`, `isPortalUser()`. `MsClient::portalUsers()`; `users.client_id` masuk `referencingColumns()` sehingga klien yang punya akun portal tidak bisa dihapus.
- `UserFactory::portal(MsClient $client)`.
- Form User tidak menampilkan role `Client`; daftar Pengguna tidak menampilkan akun portal (`UserResource::getEloquentQuery()`).
- ERD diperbarui (`users.client_id`, `users.active`, relasi `ms_client → users`).
- **Belum:** `php artisan migrate` dan `php artisan db:seed --class=RoleSeeder` di MySQL lokal dan staging (dijalankan pemilik project). Sebelum migrate, halaman Klien dan Pengguna di MySQL lokal akan error karena `users.client_id` belum ada.
