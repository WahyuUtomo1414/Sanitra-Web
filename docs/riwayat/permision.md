# Role dan Permission Sanitra

> **Arsip, bukan acuan.** Digantikan [hak-akses.md](../teknis/hak-akses.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status per 21 November 2026:** `RoleSeeder` berisi enam role (super_admin, Admin, Marketing, Finance, Teknis, PPIC) dan sudah dijalankan di database lokal oleh pemilik project (terakhir 21 November, setelah `shield:generate`). Sumber kebenaran matriks adalah `database/seeders/RoleSeeder.php`; tabel di dokumen ini adalah ringkasannya.
**Sumber awal:** Analisis snapshot database server yang diberikan pada 31 Oktober 2026 (berkas dump sudah dihapus). Bagian §2 menggambarkan snapshot itu, bukan kondisi sekarang.
**Package terpasang:** `spatie/laravel-permission` 8.3.0, `bezhansalleh/filament-shield` 4.3.1, Filament 5.9.0

## 1. Cara kerja di aplikasi ini

- Spatie menyimpan role di `roles`, permission di `permissions`, hubungan role ke permission di `role_has_permissions`, dan hubungan user ke role di `model_has_roles`. `model_has_permissions` tersedia untuk permission langsung ke user, tetapi kosong pada snapshot server.
- Model `User` memakai trait `HasRoles`. `UserSeeder` memanggil `syncRoles()` untuk keenam akun contoh (termasuk `admin@gmail.com` dan `ppic@gmail.com` sejak 15 November 2026).
- Nama role disimpan di enum `App\Enums\RoleName` (`SuperAdmin`, `Admin`, `Marketing`, `Finance`, `Teknis`, `Ppic`). Seeder dan guard di Filament memakai enum ini, bukan string literal, agar rename aman.
- Filament Shield terpasang pada panel `dashboard`. Shield menghasilkan nama permission dari resource, page, dan widget. Format konfigurasi proyek adalah `Aksi:Subjek` dengan huruf Pascal, misalnya `ViewAny:TransSalesQuotationHd` dan `Create:Role`.
- Policy resource memanggil `$authUser->can('Aksi:Subjek')`. Permission menentukan akses ke resource dan aksinya. Beberapa widget memakai pemeriksaan role langsung melalui `hasAnyRole()`.
- `User::canAccessPanel()` menolak akun tanpa karyawan atau dengan karyawan nonaktif (kecuali Super Admin). Pembatasan menu dan aksi selebihnya berasal dari policy/permission dan logika widget.
- Shield dikonfigurasi dengan `super_admin.define_via_gate = false`. Artinya role `super_admin` mendapat permission yang diberikan secara eksplisit, bukan akses otomatis ke permission baru melalui Gate.

## 2. Kondisi pada snapshot database server

| Role | Jumlah permission | Jumlah user yang tertaut di `model_has_roles` |
| --- | ---: | ---: |
| `super_admin` | 221 | 1 |
| `Marketing` | 0 | 0 |
| `Finance` | 0 | 0 |
| `Teknis` | 0 | 0 |

Snapshot memuat 4 user, 4 role, dan 221 permission. Semua 221 baris `role_has_permissions` mengarah ke `super_admin`; tidak ada pemberian permission langsung ke user. Ini hanya menggambarkan isi dump tersebut, bukan jaminan kondisi database server setelah dump dibuat.

Ada 18 subjek dengan 12 aksi standar masing-masing: `Activity`, `ErrorLog`, `MsBankAccount`, `MsClient`, `MsCompany`, `MsEmployee`, `MsItem`, `MsItemCategory`, `MsProjectType`, `MsProjectWorkflow`, `MsStatus`, `MsUnit`, `Role`, `TransSalesInvoiceHd`, `TransSalesOrderHd`, `TransSalesPayment`, `TransSalesQuotationHd`, dan `User`. Lima subjek lain hanya memiliki izin `View`: `ImportMasterData`, `MonthlyQuotationsChart`, `OwnerStats`, `ProjectStatusChart`, dan `WelcomeWidget`.

Daftar permission pada dump adalah snapshot. Saat menulis seeder, cocokkan lagi dengan resource, page, widget, dan policy yang ada saat itu; jangan mengandalkan ID permission atau menganggap daftar lama sudah lengkap.

## 3. Seeder yang ada sekarang

`RoleSeeder` memastikan permission sesuai §6 tersedia dan memakai `syncPermissions()` untuk Admin, Marketing, Finance, Teknis, PPIC, serta `super_admin` dengan guard `web`. Dua permission khusus `super_admin` (`Close:TransSalesOrderHd` dan `Override:TransProjectHd`) ditulis dalam konstanta `SUPER_ADMIN_ONLY_PERMISSIONS` dan dibuat via `firstOrCreate()` sebelum super admin disinkronkan dengan seluruh permission `web`. `Access:ImportMasterData` sekarang dipegang role Admin. `UserSeeder` mengaitkan enam user contoh ke role masing-masing lewat `syncRoles()` dengan enum `RoleName`. Seeder sudah dijalankan di database lokal; server belum diverifikasi.

Shield menyediakan perintah `shield:seeder` untuk mengekspor role dan permission dari database. Mapping aplikasi ini ditulis langsung di `RoleSeeder`, sehingga tidak bergantung pada hasil ekspor snapshot server lama.

## 4. Keputusan seeder

1. `RoleSeeder` menerapkan matriks §6 dengan `syncPermissions()`. Izin manual yang tidak ada di matriks akan dilepas dari Marketing, Finance, dan Teknis saat seeder dijalankan ulang.
2. Permission diidentifikasi dengan nama dan guard `web`, bukan ID dump. Seeder memakai API Spatie dan membersihkan cache permission sebelum dan sesudah sinkronisasi.
3. `super_admin` diselaraskan dengan semua permission `web` yang tersedia saat seeder berjalan. Jika Shield menghasilkan permission baru setelah itu, jalankan ulang `RoleSeeder`.
4. Akun development tetap dibuat oleh `UserSeeder`; seeder tidak mengimpor user atau password dari snapshot server.

## 5. Inventaris tombol yang perlu diatur

Tombol CRUD bawaan Filament (`CreateAction`, `ViewAction`, `EditAction`, `DeleteAction`, restore, dan force delete) mengikuti policy resource terkait. Permission standar seperti `Create:TransSalesPayment` sudah dibuat Shield; seeder cukup memberikannya ke role yang tepat. Kondisi bisnis seperti status Draft atau Pending tetap perlu diperiksa selain permission.

| Halaman dan tombol | Status pengamanan kode | Permission / keputusan |
| --- | --- | --- |
| Quotation — **Kirim Penawaran** | Role (enum `RoleName`), permission, dan kesiapan Draft dicek | `Send:TransSalesQuotationHd` |
| Quotation — **Setujui Penawaran** | Role (enum `RoleName`), permission, dan status Sent dicek | `Approve:TransSalesQuotationHd` |
| Quotation — **Revisi** | Role (enum `RoleName`), permission, dan status Sent dicek | `Revise:TransSalesQuotationHd` |
| Quotation — **Tolak** | Role (enum `RoleName`), permission, dan status Sent dicek | `Reject:TransSalesQuotationHd` |
| Sales Order — **Buat Invoice** | Izin dicek di tombol, halaman, dan submit | Permission standar `Create:TransSalesInvoiceHd`; tidak ada tombol Add di daftar Invoice karena invoice dibuat dari termin SO |
| Sales Order — **Buat Project** | Tombol di halaman View SO (SO Berjalan, belum punya project) membuka halaman Create Project | `Create:TransProjectHd` (PPIC, super_admin) |
| Sales Order — **Tutup SO** | Permission dicek via `Gate::allows()` + policy Update + status SO | `Close:TransSalesOrderHd` (custom permission, hanya diberikan ke `super_admin`) |
| Invoice — **Batalkan Invoice** | Permission, izin Update Invoice, dan syarat status/payment dicek | `Void:TransSalesInvoiceHd` |
| Payment — **Konfirmasi Pembayaran** | Permission dan status Pending dicek di dua lokasi | `Confirm:TransSalesPayment` |
| Payment — **Tolak Pembayaran** | Permission dan status Pending dicek di dua lokasi | `Reject:TransSalesPayment` |
| Halaman Import Master Data — **Mulai Import** | Halaman, submit, dan route unduh template memeriksa permission | `Access:ImportMasterData` (custom permission, role Admin dan `super_admin`) |

`Catat Pembayaran` pada Invoice memakai `CreateAction` dan sudah memeriksa `TransSalesPaymentResource::canCreate()`; izinnya adalah permission standar `Create:TransSalesPayment`. Tombol lihat dokumen dan Download PDF dapat mengikuti izin View data terkait. Export Excel perlu diputuskan terpisah: jika pengguna yang boleh melihat daftar belum tentu boleh mengunduh seluruh data, buat permission `Export` untuk aksi tersebut.

Pemeriksaan izin pada action bisnis di atas diterapkan saat tombol ditampilkan dan saat request dijalankan. Konfigurasi/route cache yang lama harus diperbarui saat aplikasi dijalankan dengan kode ini (`php artisan config:clear && php artisan route:clear`).

### Izin aksi Project

| Aksi | Permission | Role |
| --- | --- | --- |
| Buat dan ubah Project | `Create:TransProjectHd`, `Update:TransProjectHd` | Super Admin, PPIC |
| Ubah Status tahap | `UpdateStageStatus:TransProjectHd` | Super Admin, PPIC, Teknis |
| Centang Selesai dan Batal Centang tahap (project Konstruksi) | `UpdateStageStatus:TransProjectHd` (izin yang sama; tidak ada izin baru) | Super Admin, PPIC, Teknis |
| Sunting Struktur Tahap | `ManageStages:TransProjectHd` | Super Admin, PPIC |
| Catat Kendala | `CreateIssue:TransProjectHd` | Super Admin, PPIC, Teknis |
| Selesaikan Kendala | `ResolveIssue:TransProjectHd` | Super Admin, PPIC (syarat "PIC project" dihapus 15 November 2026) |
| Override tahap terkunci | `Override:TransProjectHd` | Super Admin |
| Kelola Planning (Simpan Draft, Finalisasi) — paket B | `ManagePlanning:TransProjectHd` | Super Admin, PPIC |
| Lihat halaman Planning dan Kurva S, unduh PDF Kurva S — paket B/C | `View:TransProjectHd` | Semua pemegang izin lihat project |

Aksi Centang Selesai dan Batal Centang memakai `->authorize('UpdateStageStatus:TransProjectHd')` (tombol tersembunyi tanpa izin) dan `Gate::authorize()` di dalam action, sama dengan Ubah Status. Izin **Kelola Planning** (`ManagePlanning:TransProjectHd`, label Shield "Kelola Planning Project") ditambahkan 21 November 2026 untuk paket B; berlaku untuk semua project Konstruksi. Izin ini baru ada di database setelah `shield:generate` dan `RoleSeeder` dijalankan.

### Izin aksi BAST

| Aksi | Permission | Role |
| --- | --- | --- |
| Buat BAST | `Create:TransBast` | Super Admin, Teknis |
| Ubah BAST Draft | `Update:TransBast` | Super Admin, Teknis |
| Download PDF dan lihat dokumen | `View:TransBast` | Super Admin, Teknis, PPIC, Marketing, Finance |
| Unggah dokumen bertanda tangan | `UploadSigned:TransBast` | Super Admin, Teknis |
| Hapus BAST Draft | `Delete:TransBast` | Super Admin, Teknis |

## 6. Mapping role yang disepakati

`ViewAny` membuka daftar/menu resource; `View` membuka detail. `Full` di bawah berarti semua **alur yang tersedia di UI** untuk modul tersebut, bukan otomatis semua 12 permission yang dihasilkan Shield. Aksi yang memang dinonaktifkan oleh resource tetap dinonaktifkan.

| Area | Marketing | Finance | Teknis |
| --- | --- | --- | --- |
| Quotation (`TransSalesQuotationHd`) | Full: daftar, lihat, buat, ubah/hapus saat Draft, serta Kirim, Setujui, Revisi, Tolak | `ViewAny`, `View` saja | Tidak diberi akses |
| Sales Order (`TransSalesOrderHd`) | `ViewAny`, `View`, `Update` untuk catatan | `ViewAny`, `View`, `Update` untuk catatan; Buat Invoice memakai izin Create Invoice terpisah | `ViewAny`, `View` saja |
| Invoice (`TransSalesInvoiceHd`) | Tidak diberi akses menu | Full alur tersedia: `ViewAny`, `View`, `Update` sebelum ada pembayaran, Buat Invoice dari SO, Batalkan Invoice | Tidak diberi akses |
| Pembayaran (`TransSalesPayment`) | Tidak diberi akses menu | Full alur tersedia: `ViewAny`, `View`, `Create`, Konfirmasi, Tolak | Tidak diberi akses |
| Kategori Item (`MsItemCategory`) dan Item (`MsItem`) | `ViewAny`, `View` saja | Tidak diberi akses | Tidak diberi akses |
| Client (`MsClient`) | Full CRUD yang tersedia, termasuk kontak dan dokumen client | `ViewAny` saja (daftar Client; detail belum diizinkan) | `ViewAny`, `View` saja |
| Tipe Project (`MsProjectType`) dan Tahap Pekerjaan (`MsProjectWorkflow`, tab di halaman Tipe Project) | `ViewAny`, `View` saja | Tidak diberi akses | `ViewAny`, `View` saja |
| Rekening Bank (`MsBankAccount`) | Tidak diberi akses | `ViewAny`, `View` saja | Tidak diberi akses |
| Profil Saya (`UserProfileResource`) | Lihat dan ubah profil sendiri | Lihat dan ubah profil sendiri | Lihat dan ubah profil sendiri |
| Project (`TransProjectHd`) | Lihat daftar dan detail | Lihat daftar dan detail | Lihat, Ubah Status tahap, Catat Kendala |
| Dokumen BAST | Lihat dan unduh PDF | Lihat dan unduh PDF | Kelola sesuai status dan izin |
| Dashboard | Widget Marketing | Widget Finance | Widget Teknis |

**Role tambahan (15 November 2026):**

| Role | Cakupan |
| --- | --- |
| Admin | Kelola master data: Perusahaan, Karyawan, Client, Rekening Bank, Unit, Kategori Item, Item, Tipe Project, Tahap Pekerjaan (`MsProjectWorkflow`) (`ViewAny`, `View`, `Create`, `Update`, `Delete`); lihat Status; `Access:ImportMasterData`. Tidak punya akses transaksi. |
| PPIC | Project penuh (buat, ubah, sunting struktur tahap, Ubah Status, Catat dan Selesaikan Kendala); lihat Sales Order, BAST, Client, Tipe Project beserta Tahap Pekerjaan; widget Teknis. |

**Izin tombol khusus yang mengikuti mapping:** `Send`, `Approve`, `Revise`, dan `Reject` Quotation untuk Marketing; `Create:TransSalesInvoiceHd`, `Void:TransSalesInvoiceHd`, `Create:TransSalesPayment`, `Confirm:TransSalesPayment`, dan `Reject:TransSalesPayment` untuk Finance; `Close:TransSalesOrderHd` dan `Override:TransProjectHd` hanya untuk `super_admin`; `Access:ImportMasterData` untuk Admin. `Create` Invoice/Payment adalah permission standar Shield; sembilan permission bisnis lain terdaftar di `config/filament-shield.php` kunci `custom_permissions`. Profil Saya tidak memerlukan permission Shield tersendiri karena resource sudah membatasi query dan aksi ke user yang sedang login.

Widget per role (diperbarui 22 November 2026; semua memakai `canView()` dengan enum `RoleName`, dan tiap widget hanya untuk role yang disebut, sehingga super_admin tidak melihat widget role lain secara dobel):

| Role | Widget (urut `$sort`) |
| --- | --- |
| Semua | `WelcomeWidget` |
| super_admin (Owner) | `OwnerStats` (data asli, termasuk project Konstruksi terlambat menurut Kurva S), `MonthlyQuotationsChart`, `ProjectStatusChart` |
| Marketing | `MarketingStatsWidget`, `PendingQuotationsTable` (quotation Dikirim menunggu respons), `MarketingConversionChartWidget` |
| Finance | `FinanceStatsWidget`, `ReadyToBillTermsTable`, `OverdueInvoicesTable`, `FinanceRevenueChartWidget`, `FinanceInvoiceStatusChartWidget` |
| PPIC | `TeknisStatsWidget`, `OrdersWithoutProjectTable` (dengan tombol Buat Project), `DraftPlanningsTable`, `ProjectStatusChart`, `OpenProjectIssuesTable` |
| Teknis | `TeknisStatsWidget`, `ActiveProjectsTable`, `OpenProjectIssuesTable` |
| Admin | `AdminStatsWidget` (jumlah master data aktif, tautan Import Master Data) | Permission `View` widget yang mungkin dihasilkan Shield tidak otomatis menjadi pemeriksaan di method tersebut; seeder dan kode widget perlu dibuat konsisten bila nanti akses dashboard dipindahkan ke permission.

**Batas mapping saat ini:** Tombol Tutup SO belum diberikan ke Marketing, Finance, atau Teknis; sementara hanya `super_admin` yang boleh. Untuk frasa “full akses” Client dan Quotation, cakupan `Restore`/`ForceDelete` dan aksi massal perlu dipastikan sebelum seeder final; izin destruktif tersebut tidak diasumsikan otomatis dari kata “full”.

## 7. Status pengamanan action

1. [x] Edit/hapus Quotation Draft memeriksa role Marketing/super admin (via enum `RoleName`), policy `Update`/`Delete`, dan status. Tombol Kirim, Setujui, Revisi, Tolak memeriksa role serta permission khusus.
2. [x] Buat Invoice dari SO memeriksa `Create:TransSalesInvoiceHd` pada tombol, halaman tujuan, dan method submit; izin Update catatan SO tidak lagi menjadi dasar pembuatan Invoice.
3. [x] Halaman lama `CreateOrderProject` dihapus. Project dibuat lewat resource Project (`/dashboard/projects/create?order=<id>`), dibuka dari tombol Buat Project di halaman SO dan dijaga `Create:TransProjectHd`.
4. [x] Konfirmasi/Tolak Payment di halaman Payment dan relation manager Invoice memeriksa permission khusus masing-masing. Batalkan Invoice memeriksa `Void:TransSalesInvoiceHd`. Tutup SO memakai permission `Close:TransSalesOrderHd` (bukan hardcoded role).
5. [x] `UserProfileResource` tetap membatasi akses ke profil user login; role seeder tidak memberi `View:User` atau `Update:User` hanya untuk fitur Profil Saya.
6. [x] Halaman Import Master Data, method import, dan route unduh template memakai permission `Access:ImportMasterData` (bukan hardcoded role).

## 8. Urutan Shield dan seeder

1. Untuk mapping yang sudah ditulis, **tidak wajib** menjalankan `shield:generate` lagi: `RoleSeeder` memakai `firstOrCreate()` untuk semua permission yang dipakai, termasuk permission custom. Jalankan `shield:generate --all --option=permissions --panel=dashboard --no-interaction` bila ada resource/page/widget baru dan ingin permission Shield untuk entitas baru tersebut. Shield tidak perlu diinstal ulang.
2. Jalankan `RoleSeeder` sebelum `UserSeeder`. Urutan itu sudah dipakai oleh `SanitraMasterSeeder`. `syncPermissions()` menyelaraskan izin semua role non-super-admin secara penuh: izin tambahan yang pernah diberikan manual akan dilepas saat seeder dijalankan ulang.
3. `super_admin.define_via_gate = false`, sehingga `RoleSeeder` menyelaraskan role super admin dengan semua permission `web` yang tersedia saat seeder berjalan. Permission baru yang dihasilkan Shield setelahnya memerlukan rerun `RoleSeeder`.
4. Perintah `shield:seeder` adalah ekspor dari kondisi database saat dijalankan dan tidak diperlukan untuk mapping yang sudah ditulis di `RoleSeeder`.

Per 21 November 2026 pemilik project sudah menjalankan `shield:generate` dan `RoleSeeder` di database lokal. Kondisi database server belum diverifikasi. Jangan biarkan `bootstrap/cache/config.php` tertinggal (lihat [testing-safety.md](../testing-safety.md)).

## 9. Referensi package

- [Spatie: seeding role dan permission](https://spatie.be/docs/laravel-permission/v8/advanced-usage/seeding)
- [Spatie: permission melalui role](https://spatie.be/docs/laravel-permission/v8/basic-usage/role-permissions)
- [Spatie: cache permission](https://spatie.be/docs/laravel-permission/v8/advanced-usage/cache)
- [Filament Shield: konfigurasi dan perintah](https://filamentphp.com/plugins/bezhansalleh-shield?v=v3)
