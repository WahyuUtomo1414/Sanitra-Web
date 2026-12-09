# Task 04 — Permission, Notifikasi, dan Dashboard

**Tujuan:** mengatur hak akses project sesuai matriks SRS v2.0 bagian 3.14, dan memastikan notifikasi serta dashboard mengikuti alur baru.

**Acuan:** [permision.md](../../riwayat/permision.md), [implementation/notification.md](../../riwayat/implementation/notification.md), `database/seeders/RoleSeeder.php`.

## Pembaruan 15 November 2026 — role Admin dan PPIC

Keputusan pemilik project setelah task ini selesai. Matriks di §2 sudah disesuaikan dengan keputusan ini dan dengan `RoleSeeder` (dicek 21 November 2026). Isi §3 dan §1 adalah riwayat pengerjaan awal yang masih memakai empat role.

| Role | Cakupan |
| --- | --- |
| super_admin | Semua fitur, termasuk Override dan Tutup SO. |
| Admin | Kelola semua master data dan impor master data. |
| Marketing, Finance | Tidak berubah: melihat Project dan BAST. |
| Teknis | Melihat Project, **Ubah Status tahap**, **Catat Kendala**, dan seluruh izin BAST. Tidak lagi membuat project, menyunting struktur tahap, atau menyelesaikan kendala. |
| PPIC | Membuat dan mengubah Project, menyunting struktur tahap, Ubah Status tahap, Catat dan **Selesaikan Kendala**; melihat BAST dan Sales Order. |

- Kendala diselesaikan oleh pemegang izin `ResolveIssue:TransProjectHd` (PPIC dan super_admin). Syarat "harus PIC project" dihapus dari `ResolveProjectIssueService`.
- Email "Sales Order siap dibuat project" dan "project dibuat" dikirim ke PPIC dan Teknis.
- Akun contoh: `admin@gmail.com` dan `ppic@gmail.com` (`UserSeeder`), karyawan berposisi Admin dan PPIC (`EmployeeSeeder`).

## 1. Sudah sesuai (jangan diubah)

- `ProjectCreatedNotification` — email saat project dibuat (penerima sekarang PPIC dan Teknis, lihat pembaruan di atas).
- `TermReadyToBillNotification` — email ke Finance saat termin Ready to Bill.

## 2. Matriks izin (berlaku)

| Izin | super_admin | PPIC | Teknis | Marketing | Finance |
| --- | --- | --- | --- | --- | --- |
| `ViewAny:TransProjectHd`, `View:TransProjectHd` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `Create:TransProjectHd`, `Update:TransProjectHd` | ✓ | ✓ | – | – | – |
| `UpdateStageStatus:TransProjectHd` | ✓ | ✓ | ✓ | – | – |
| `ManageStages:TransProjectHd` | ✓ | ✓ | – | – | – |
| `CreateIssue:TransProjectHd` | ✓ | ✓ | ✓ | – | – |
| `ResolveIssue:TransProjectHd` | ✓ | ✓ | – | – | – |
| `Override:TransProjectHd` | ✓ | – | – | – | – |

Admin tidak memegang izin Project. Syarat "harus PIC project" untuk menyelesaikan kendala sudah dihapus; `ResolveProjectIssueService` hanya menerima PPIC atau super_admin.

## 3. Pekerjaan (riwayat pengerjaan awal, empat role)

Daftar di bawah ditulis sebelum role PPIC ada. Izin Teknis yang disebut di sini (`Create`, `Update`, `ManageStages`, `ResolveIssue`) sudah dipindah ke PPIC; yang berlaku adalah §2.

- [x] `config/filament-shield.php` → `custom_permissions`: tambah lima izin kustom dengan label Indonesia:
  - `UpdateStageStatus:TransProjectHd` → `'Ubah Status Tahap'`
  - `ManageStages:TransProjectHd` → `'Sunting Struktur Tahap'`
  - `CreateIssue:TransProjectHd` → `'Catat Kendala Project'`
  - `ResolveIssue:TransProjectHd` → `'Selesaikan Kendala Project'`
  - `Override:TransProjectHd` → `'Override Tahap Terkunci'`
- [x] Buat policy saja, tanpa menulis permission ke database: `php artisan shield:generate --resource=TransProjectHdResource --option=policies --panel=dashboard --no-interaction`. Hasilnya `app/Policies/TransProjectHdPolicy.php`. Bila perintah gagal atau ragu apakah ia menyentuh database, tulis policy manual dengan menyalin `app/Policies/TransSalesOrderHdPolicy.php`.
- [x] `RoleSeeder::ROLE_PERMISSIONS['Teknis']`: tambah `ViewAny`, `View`, `Create`, `Update`, `UpdateStageStatus`, `ManageStages`, `CreateIssue`, `ResolveIssue` untuk `TransProjectHd`.
- [x] `RoleSeeder::ROLE_PERMISSIONS['Marketing']` dan `['Finance']`: tambah `ViewAny:TransProjectHd` dan `View:TransProjectHd`.
- [x] `RoleSeeder::SUPER_ADMIN_ONLY_PERMISSIONS`: tambah `Override:TransProjectHd`.
- [x] Pastikan setiap aksi di task 03 memakai `Gate::authorize()` di `visible()` dan di closure `action()`.

## 4. Notifikasi

- [x] `resources/views/emails/project-created.blade.php` dan `app/Mail/ProjectCreatedMail.php`: hapus kalimat yang menyebut DP atau pembayaran pertama, bila ada.
- [x] Tombol **Test Email** di `ViewTransSalesOrderHd` tidak diubah di paket ini.

## 5. Dashboard

- [x] `app/Filament/Widgets/TeknisStatsWidget.php`: tambah stat **Project Terkendala** (jumlah project berstatus `blocked`). Stat "Project aktif" menghitung project `on_progress` dan `blocked`.
- [x] `app/Filament/Widgets/ProjectStatusChart.php` dan `OwnerStats.php`: bila memetakan status project, tambahkan `blocked`.
- [x] Jalankan `grep -rn "OrderStatus::Draft\|'draft'" app/Filament/Widgets` dan pastikan tidak ada widget yang masih menghitung Sales Order `draft`.

## 6. Dokumentasi

- [x] `docs/permision.md`: tambah izin di bagian inventaris tombol dan mapping role.

## Verifikasi

- Hitung di `RoleSeeder`: role PPIC punya tepat 8 izin berakhiran `TransProjectHd`, Teknis 4 (`ViewAny`, `View`, `UpdateStageStatus`, `CreateIssue`). Seeder **tidak dijalankan agent**.
- `php -l` dan `vendor/bin/pint --dirty --format agent`.

Perintah database dijalankan pemilik project; daftarnya di [task/README.md](../README.md) bagian "Perintah database".

## Selesai bila

Setiap role melihat menu dan tombol project sesuai matriks §2, dan aksi ditolak di server bila dipanggil tanpa izin.

Aksi memakai otorisasi Filament `authorize()` untuk visibilitas dan `Gate::authorize()` di handler mutasi. Aksi Buat Project membuka halaman create yang diperiksa policy. Shield membuat satu policy dan nol permission.
