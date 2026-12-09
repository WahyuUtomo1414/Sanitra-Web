# Task 00 — Prasyarat

**Tujuan:** aplikasi mengenali tipe project Konstruksi lewat alur kerja (kolom `category`), punya master workflow Konstruksi, (semula juga saklar paket addendum; saklar itu dihapus, lihat §3).

> Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.

## 1. Alur kerja tipe project [A]

**Peran tipe vs alur kerja** (keputusan 21 November 2026, opsi B):

| | Tipe Project | Alur Kerja (`category`) |
| --- | --- | --- |
| Isi | Nama, perusahaan (`company_id`), master workflow (daftar tahap) | Mesin yang menjalankan project: `konsultan` (ubah status tahap), `konstruksi` (centang tahap), `support_service` (kontrak dan periode, tanpa tahap) |
| Jumlah | Boleh bertambah (perusahaan baru, varian pekerjaan) | Tetap tiga, ditentukan kode |
| Diubah | Admin lewat menu Tipe Project | Sekali saat tipe dibuat; terkunci setelah dipakai |

Beberapa tipe boleh berbagi satu alur dengan workflow berbeda. Full/Half Service bukan tipe project, melainkan `service_type` di kontrak Support Service (SRS 3.8.1).

- [x] Enum baru `app/Enums/ProjectCategory.php` (string): `Konsultan = 'konsultan'`, `Konstruksi = 'konstruksi'`, `SupportService = 'support_service'`, dengan `label()` (`'Konsultan'`, `'Konstruksi'`, `'Support Service'`).
- [x] Migration `add_category_to_ms_project_type_table`: kolom `category` `string(32)`, nullable, setelah `name`. Data lama: isi `konsultan` untuk tipe bernama `Konsultan` di dalam `up()`.
- [x] `MsProjectType`: cast `'category' => ProjectCategory::class`; helper `isConstruction(): bool`.
- [x] `TransProjectHd`: helper `isConstruction(): bool` (lewat `projectType`), dipakai semua service dan halaman. Jangan membandingkan nama tipe.
- [x] Form `MsProjectType`: `Select` berlabel **Alur Kerja** (kolom `category`, wajib untuk data baru). Tabel, infolist tipe, dan infolist project menampilkan label yang sama. Label "Kategori" diganti 21 November 2026 agar tidak terbaca sebagai tipe kedua.
- [x] Alur kerja dikunci setelah tipe dipakai: `MsProjectType::isCategoryLocked()` bernilai benar bila tipe sudah punya quotation atau project (termasuk yang dihapus lunak). Field di form dinonaktifkan, dan hook `updating` di model menolak perubahan dengan `DomainException`. Tipe lama yang alurnya masih kosong tetap boleh diisi sekali.
- [x] Label tampilan `MsProjectType::display_name`: nama saja bila alur kerja kosong atau labelnya sama dengan nama tipe (tanpa beda huruf besar/kecil dan spasi tepi), misalnya `Konstruksi`; selain itu `"{nama} ({alur kerja})"`, misalnya `IPAL Pabrik (Konstruksi)`. Dipakai di semua layar internal: pilihan Tipe Proyek di form quotation dan Master Workflow, filter Tipe Project, kolom Tipe Proyek di tabel quotation, SO, project, dan Master Workflow, infolist quotation, SO, project, dan Master Workflow, serta isian Tipe Project di form buat project. PDF quotation untuk klien tetap memakai nama tipe saja.
- [x] `ProjectSeeder` hanya mengisi `category` bila masih kosong, agar tidak menabrak kunci alur kerja atau pilihan Admin.
- [x] `docs/database.md` §4.5: dokumentasikan kolom baru.

## 2. Master workflow Konstruksi [A]

- [x] `database/seeders/ProjectSeeder.php`: tambah tipe `'Konstruksi'` dengan `category = konstruksi` dan 11 tahap dari [bisnis-type/konstruksi.md §3.1](../../riwayat/bisnis-type/konstruksi.md), termasuk detail pekerjaan. Bobot ini disetujui sebagai nilai awal (21 November 2026); Sanitra mengubahnya lewat menu Master Workflow.
- [x] Pastikan tipe Konsultan juga diisi `category = konsultan` oleh seeder.
- [x] `'Kontraktor'` tetap di `OBSOLETE_TYPES` (nama lama); jangan dihidupkan lagi.
- [x] Total bobot 11 tahap = 100 (verifikasi dengan membaca ulang array).

## 3. Feature flag addendum [B][C] — dihapus

**Dihapus 21 November 2026** (commit `konstruksi: planning dan kurva s aktif tanpa flag`): Penawaran Tambahan sudah ditandatangani dan DP dibayar, jadi Planning dan Kurva S selalu aktif untuk project Konstruksi. `config/sanitra.php`, `.env.example`, dan `App\Support\Features` kembali seperti sebelum flag dibuat. Item di bawah dicentang karena sempat dikerjakan (commit `konstruksi 00b`), lalu dicoret.

- [x] ~~`config/sanitra.php`: tambah~~ (dihapus)
  ```php
  'features' => [
      'construction_planning' => (bool) env('SANITRA_FEATURE_CONSTRUCTION_PLANNING', false),
  ],
  ```
- [x] ~~`.env.example`: tambah `SANITRA_FEATURE_CONSTRUCTION_PLANNING=false`. Jangan menyentuh `.env`.~~
- [x] ~~Satu helper agar tidak tersebar: `App\Support\Features::constructionPlanning(): bool`. Semua kode paket B dan C memanggil helper ini.~~

## Verifikasi

- `php -l` dan `vendor/bin/pint --dirty --format agent`.
- `php artisan migrate:status` menampilkan migration baru sebagai `Pending`.

Perintah database dijalankan pemilik project (urutan di [task/README.md](../README.md) bagian "Perintah database"), ditambah `php artisan db:seed --class=ProjectSeeder`.

## Selesai bila

Tipe Konstruksi tersedia dengan 11 tahap, alur kerja terbaca dari model dan terkunci setelah tipe dipakai, dan project Konstruksi baru selalu lewat planning (tanpa flag).
