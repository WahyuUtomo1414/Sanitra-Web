# Hak Akses

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Hak akses memakai Spatie Permission dan Filament Shield. Ada delapan role di enum `RoleName`. **Sumber matriksnya adalah `database/seeders/RoleSeeder.php`**; tabel di bawah adalah ringkasannya.

Nama izin berbentuk `Aksi:Model`, misalnya `Confirm:TransSalesPayment`.

## 2. Transaksi

L = lihat. Kolom kosong berarti tidak punya akses. Super Admin punya semua izin.

| Modul | Marketing | Finance | Teknis | PPIC | Supervisor | Operator |
| --- | --- | --- | --- | --- | --- | --- |
| Quotation | L, buat, ubah, hapus, kirim, setujui, revisi, tolak | L | | | | |
| Sales Order | L, ubah | L, ubah | L | L | | |
| Project | L | L | L, ubah status tahap, catat kendala | L, buat, ubah, ubah status tahap, sunting struktur, planning, catat dan selesaikan kendala | L | |
| BAST | L | L | L, buat, ubah, hapus, unggah bertanda tangan | L | | |
| Invoice | | L, buat, ubah, batalkan | | | | |
| Pembayaran | | L, buat, konfirmasi, tolak | | | | |
| Kontrak layanan | L | L | L, buat, ubah, tutup periode | L | L | |
| LKH | | | L | | L, verifikasi | L, isi |

Admin tidak punya akses transaksi.

## 3. Master

| Master | Admin | Role lain |
| --- | --- | --- |
| Perusahaan, Karyawan, Unit | Kelola | |
| Klien | Kelola | Marketing kelola; Finance, Teknis, PPIC lihat |
| Rekening Bank | Kelola | Finance lihat |
| Kategori Item, Item, Template Termin | Kelola | Marketing lihat |
| Tipe Project dan tahapnya | Kelola | Marketing, Teknis, PPIC lihat |
| Daftar Pekerjaan IPAL | Kelola | Teknis, Supervisor lihat |
| Status | Lihat | |
| Import Excel | Ya | |

Kelola berarti lihat, buat, ubah, hapus, dan pulihkan.

Tab **Akun Portal** di halaman Klien (`ManagePortalUser:MsClient`): Super Admin, Admin, Marketing, dan PPIC membuat akun, reset password, dan menonaktifkan/mengaktifkan akun Portal Client. Finance dan Teknis tidak melihat tab ini.

### Role Client (Portal Client, `/portal`)

Role `Client` tidak punya permission apa pun dan tidak bisa masuk `/dashboard`. Akses portal diatur `User::canAccessPanel` (akun portal aktif, role Client, klien aktif) dan semua data lewat `App\Services\Client\ClientPortalProjectScope` (project milik klien itu, kategori Konsultan/Konstruksi). Super Admin tidak bisa masuk `/portal`. Rincian: [portal-client.md](../modul/portal-client.md); rancangan di [task/portal-client/](../task/portal-client/README.md).

## 4. Hanya Super Admin

- `Close:TransSalesOrderHd`: menutup Sales Order secara manual.
- `Override:TransProjectHd`: mengubah tahap yang terkunci.
- Pengguna, Role & Izin, dan Log Error. Tidak ada role lain yang diberi izinnya.

## 5. Pembatasan selain izin

| Pembatasan | Penjaga |
| --- | --- |
| Teknis hanya melihat project perusahaannya | `ProjectCompanyScope` |
| Kendala Support Service ditangani menurut role pencatatnya | `ProjectIssueAccess` |
| Operator dan Supervisor terbatas pada LKH kontraknya | `DailyReportGuard`; rincian di [support-service.md](../modul/support-service.md) |
| Akun tanpa karyawan aktif ditolak masuk, kecuali Super Admin | `User::canAccessPanel()` |
| Activity Log selain Super Admin hanya berisi aktivitas sendiri | `ActivityLogResource` |

## 6. Widget dashboard

Widget diatur dengan pemeriksaan role di `canView()`, bukan dengan izin `View:...Widget`.

| Role | Widget |
| --- | --- |
| Semua | `WelcomeWidget` |
| Super Admin | `OwnerStats`, `MonthlyQuotationsChart`, `ProjectStatusChart` |
| Admin | `AdminStatsWidget` |
| Marketing | `MarketingStatsWidget`, `PendingQuotationsTable`, `MarketingConversionChartWidget` |
| Finance | `FinanceStatsWidget`, `ReadyToBillTermsTable`, `OverdueInvoicesTable`, `FinanceRevenueChartWidget`, `FinanceInvoiceStatusChartWidget` |
| PPIC | `TeknisStatsWidget`, `OrdersWithoutProjectTable`, `DraftPlanningsTable`, `ProjectStatusChart`, `OpenProjectIssuesTable` |
| Teknis | `TeknisStatsWidget`, `ActiveProjectsTable`, `OpenProjectIssuesTable`, `ServiceComplianceTable` |
| Supervisor | `ServiceComplianceTable` |
| Operator | `OperatorDailyReportsWidget` |

## 7. Menambah izin

1. Tambahkan izin ke `RoleSeeder`. Izin khusus juga diberi label di `config/filament-shield.php`.
2. Periksa izin di `visible()` tombol **dan** di dalam aksinya. Tombol yang tersembunyi saja tidak cukup.
3. Minta pemilik project menjalankan:

```bash
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
```

```bash
php artisan db:seed --class=RoleSeeder
```

## 8. Jebakan

- **`RoleSeeder` menimpa perubahan manual.** Ia memakai `syncPermissions()`, jadi izin yang ditambah lewat menu Role & Izin hilang saat seeder dijalankan lagi.
- **Super Admin tidak otomatis mendapat izin baru** (`define_via_gate` bernilai false). Ia hanya menerima izin yang sudah ada di tabel saat `RoleSeeder` berjalan, jadi `shield:generate` harus lebih dulu.
