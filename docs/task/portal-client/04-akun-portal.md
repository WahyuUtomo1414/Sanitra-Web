# 04 — Relation Manager Akun Portal (panel `dashboard`)

Cara tim Sanitra membuat dan mengelola akun portal. Dikerjakan sebelum halaman portal agar task 05–09 bisa diuji dengan akun sungguhan. Acuan: README §5, P4, P5, P6, P8.

## Tujuan

Marketing/PPIC (juga Admin dan Super Admin) membuat, me-reset, dan menonaktifkan akun portal dari halaman Klien. Semua aturan ada di service.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Services/Client/CreateClientPortalUserService.php` (baru) | Buat akun, cek P5 |
| `app/Services/Client/ResetClientPortalPasswordService.php` (baru) | Reset password |
| `app/Services/Client/SetClientPortalUserActiveService.php` (baru) | Nonaktifkan/aktifkan |
| `app/Filament/Resources/MsClients/RelationManagers/PortalUsersRelationManager.php` (baru) | Tab Akun Portal |
| `app/Filament/Resources/MsClients/MsClientResource.php` | Daftarkan relation manager |
| `app/Policies/` + `database/seeders/RoleSeeder.php` / `config/filament-shield.php` | Permission kelola akun portal |
| `docs/teknis/hak-akses.md`, `docs/modul/master-data.md` | Hak akses dan cara pakai |

## 1. Service

`CreateClientPortalUserService::execute(MsClient $client, string $name, string $email, string $password): User`, dalam transaksi:

1. **Syarat P5:** klien punya SO berstatus Open (`OrderStatus`) **atau** project Konsultan/Konstruksi yang sedang berjalan (`ProjectStatus` aktif). Bila tidak, `ValidationException` dengan pesan jelas, mis. "Akun portal hanya bisa dibuat untuk klien yang punya SO Open atau project Konsultan/Konstruksi yang berjalan."
2. Email unik di `users`.
3. Buat user: `client_id`, `employee_id` = null, `active` = true, role `Client`. Tolak bila entah bagaimana `employee_id` terisi (aturan README §3.1).
4. Catat log aktivitas (pola log yang sudah ada).

Reset password dan ubah status: tolak bila user bukan akun portal milik klien itu; catat log aktivitas. Menonaktifkan tidak menghapus sesi secara manual: `canAccessPanel` sudah menolak request berikutnya (task 02).

Satu klien boleh punya banyak akun (P6); tidak ada batas jumlah.

## 2. Relation manager

Di halaman Lihat dan Ubah Klien, tab **Akun Portal**:

- Kolom: nama, email, aktif (badge), tanggal dibuat.
- Header action **Buat Akun**: nama, email, password awal (dengan tombol tampilkan dan tombol "Buat password acak"). Tidak ada email terkirim (P8); setelah sukses, notifikasi mengingatkan untuk menyerahkan password langsung ke klien.
- Record action **Reset Password**, **Nonaktifkan / Aktifkan** (dengan konfirmasi).
- Tanpa aksi hapus.
- Error service tampil lewat `App\Traits\NotifiesServiceErrors`. Aksi dijaga `Gate::authorize()` di `visible()` dan di dalam `action()` (aturan umum [task/README.md](../README.md)).

## 3. Hak akses

Permission Shield baru (mis. `manage_client_portal_user`) untuk Marketing, PPIC, Admin, Super Admin. Role lain (Finance, Teknis, Operator, Supervisor) tidak melihat tab ini. Perbarui matriks di `docs/teknis/hak-akses.md`.

## Selesai bila

- Marketing membuat akun untuk klien dengan project berjalan; ditolak dengan pesan untuk klien tanpa SO Open/project berjalan.
- Reset dan nonaktif/aktif berfungsi dan tercatat di log aktivitas.
- Finance/Teknis tidak melihat tab.
- `pint` dan `php -l` bersih.

## Cara uji

- Manual di browser dengan akun Marketing dan Finance.
- Akun yang dibuat dipakai login di `/portal` (task 03).
- E2E task 10 butir 1 dan 5.
