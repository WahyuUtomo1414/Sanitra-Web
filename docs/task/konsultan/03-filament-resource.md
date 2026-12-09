# Task 03 — Filament Resource

**Tujuan:** menyediakan halaman untuk membuat dan mengelola project. Halaman hanya memanggil service dari [02-service-flow.md](02-service-flow.md); tidak ada aturan bisnis di halaman.

> **Pembaruan 15 November 2026:** membuat project, menyunting struktur tahap, dan menyelesaikan kendala sekarang dilakukan **PPIC**, bukan Teknis. Teknis hanya Ubah Status tahap dan Catat Kendala. Matriks lengkap di [04-permission-notifikasi.md §2](04-permission-notifikasi.md). Detail pekerjaan memakai `PointListTextarea` (satu baris satu poin, disimpan JSON), bukan `Textarea` biasa. Semua migration sudah dijalankan; halaman Project belum diperiksa di browser.

**Acuan:** [filament-resource.md](../../riwayat/filament-resource.md), [implementation/ui-conventions.md](../../riwayat/implementation/ui-conventions.md).

**Contoh yang ditiru:** `app/Filament/Resources/TransSalesOrderHds/` (struktur resource transaksi, aksi kustom, halaman kustom) dan `app/Filament/Resources/MsClients/RelationManagers/DocumentsRelationManager.php` (unggah dokumen ke `ms_document`).

## 1. Sudah sesuai (jangan diubah)

- Master Workflow: validasi total bobot 100 cukup berupa teks bantuan di form; penolakan sudah dilakukan saat project dibuat.

## 2. Generate resource

Tabel `trans_project_hd` sudah ada di database, jadi `--generate` berjalan dan menghasilkan field dari kolom yang sudah ada. Migration baru belum dijalankan, tetapi task 01 tidak menambah kolom ke tabel ini, jadi hasilnya lengkap.

```bash
php artisan make:filament-resource TransProjectHd --generate --soft-deletes --view --panel=dashboard --no-interaction
```

- [x] Jalankan perintah di atas. Hasilnya folder `app/Filament/Resources/TransProjectHds/` berisi `Pages/`, `Schemas/`, `Tables/`.
- [x] Rapikan hasil generate mengikuti `TransSalesOrderHdResource`: `$navigationGroup = 'Project'`, `$navigationLabel = 'Project'`, `$modelLabel = 'Project'`, `$slug = 'projects'` (slug resource lain berbahasa Inggris, misalnya `sales-orders` dan `invoices`), ikon, dan `$recordTitleAttribute = 'code'`.
- [x] Hapus dari form dan tabel hasil generate: kolom audit (`created_by`, `updated_by`, `deleted_by`) dan field yang diisi sistem.
- [x] Hapus `DeleteAction`, `ForceDeleteAction`, dan `RestoreAction` beserta bulk action-nya. Project tidak dihapus dari UI.

## 3. Halaman

### 3.1 List

- [x] Kolom: nomor, nama project, client, tipe project, PIC, progress (dengan `%`), status (badge dari `ProjectStatus::label()` dan `color()`), tanggal mulai, tanggal selesai.
- [x] Filter: status, tipe project, rentang tanggal mulai.
- [x] Export Excel mengikuti filter aktif: `ExportAction` dari `pxlrbt/filament-excel` di header halaman List, tiru `app/Filament/Resources/TransSalesOrderHds/Pages/ListTransSalesOrderHds.php`.

### 3.2 Create

- [x] Field Sales Order: `Select` berisi Sales Order berstatus `open` yang belum punya project. Label opsi: `kode · nama client`. Bila halaman dibuka dengan query `?order=<id>`, Sales Order itu terpilih otomatis.
- [x] Setelah Sales Order dipilih, tampilkan client, company, dan tipe project sebagai read-only.
- [x] Field PIC: employee aktif dari company penerbit Sales Order.
- [x] Field nama project, tanggal mulai, tanggal selesai (`DatePicker` dengan `native(false)`), catatan.
- [x] Override `handleRecordCreation()` untuk memanggil `CreateProjectFromSalesOrderService`. Tangkap `DomainException`, tampilkan sebagai notifikasi bahaya, lalu `$this->halt()` (pola di `CreateTransSalesPayment`).
- [x] Setelah berhasil, arahkan ke halaman View.

### 3.3 View

- [x] Infolist: nomor, nama, Sales Order (tautan), client, company, tipe project, PIC, tanggal, progress, status, catatan.
- [x] Bila project `blocked`, tampilkan subjudul `'Project terkendala. Selesaikan kendala untuk melanjutkan.'`.

### 3.4 Edit

- [x] Hanya nama project, PIC, tanggal mulai dan selesai, serta catatan. Field lain read-only atau disembunyikan.
- [x] Edit ditolak bila project `completed` atau `cancelled`: arahkan ke View dengan notifikasi peringatan (pola di `EditTransSalesInvoiceHd`).

## 4. Relation manager

Buat dengan `php artisan make:filament-relation-manager`. Lihat opsinya dengan `--help`. Tabel `trans_project_issue` dan kolom `work_detail` belum ada di database, jadi jangan mengandalkan `--generate` untuk relation manager: tulis kolom dan form-nya manual dari [01-model-migration.md](01-model-migration.md).

### 4.1 Tahap (`stages`)

- [x] Tabel urut `sequence`: urutan, nama tahap, detail pekerjaan (dipotong, lengkap di modal detail), bobot, status (badge), tanggal mulai dan selesai, ikon gembok bila terkunci.
- [x] Di atas tabel tampilkan total bobot dan progress project.
- [x] Tidak ada `CreateAction`, `EditAction`, atau `DeleteAction` bawaan.
- [x] Aksi baris **Ubah Status**: `Select` status dan `Textarea` catatan. Memanggil `UpdateProjectStageStatusService`. Tampil bila tahap tidak terkunci, project `on_progress`, dan pengguna punya izin `UpdateStageStatus:TransProjectHd`.
- [x] Aksi baris **Override**: `Select` status dan `Textarea` alasan (wajib). Memanggil `OverrideLockedStageService`. Tampil bila tahap terkunci, project `on_progress`, dan pengguna punya izin `Override:TransProjectHd`.
- [x] Aksi header **Sunting Struktur Tahap**: modal berisi `Repeater` yang terisi semua tahap (nama, detail, bobot, tanggal), dapat diurutkan, ditambah, dan dihapus. Memanggil `ManageProjectStagesService` dengan seluruh isi repeater. Tampil bila project `on_progress`, `hasBilledTerm()` salah, dan pengguna punya izin `ManageStages:TransProjectHd`.
- [x] Setiap aksi menangkap `DomainException` **dan** `ValidationException` dari service, lalu menampilkan pesan pertamanya sebagai notifikasi bahaya dan menahan modal tetap terbuka (`$action->halt()`). Tanpa ini, error validasi service tidak terlihat pengguna.

### 4.2 Kendala (`issues`)

- [x] Tabel urut terbaru: tanggal kendala, uraian (dipotong), tahap terkait, status (badge), diselesaikan oleh, diselesaikan pada.
- [x] Aksi header **Catat Kendala**: form berisi tanggal (bawaan hari ini), tahap terkait (opsional, pilihan dari tahap project), uraian (wajib), dan lampiran. Memanggil `OpenProjectIssueService`. Tampil bila project `on_progress` atau `blocked` dan pengguna punya izin `CreateIssue:TransProjectHd`.
- [x] Lampiran di form **Catat Kendala**: `FileUpload` `multiple()`, disk `local`, visibilitas private, direktori `documents/project-issue/<id project>`, tipe PDF, JPG, PNG, maksimal 10 MB per file. Setelah kendala dibuat, simpan tiap file sebagai baris `ms_document` lewat `$issue->documents()->create([...])` dengan `name` = nama file asli dan `file_path`.
- [x] Aksi baris **Selesaikan**: `Textarea` catatan penyelesaian (wajib). Memanggil `ResolveProjectIssueService`. Tampil bila kendala `open` dan pengguna lolos guard K-19.
- [x] Aksi baris **Detail**: modal read-only berisi semua field dan daftar lampiran dengan tombol lihat atau unduh (tiru `DocumentsRelationManager` untuk tautan sementara file private).
- [x] Tidak ada aksi ubah atau hapus.

### 4.3 Log Monitoring (`monitoring`)

- [x] Read-only, urut terbaru: waktu, pengguna, tahap (tulis `'Project'` bila kosong), jenis log, status sebelum → sesudah, progress sebelum → sesudah, catatan.
- [x] Tanpa aksi apa pun.

## 5. Halaman lain yang disesuaikan

- [x] `MsProjectWorkflowForm`: tambah `Textarea::make('work_detail')` berlabel `'Detail Pekerjaan'` (3 baris, `columnSpanFull()`), di bawah field deskripsi.
- [x] `MsProjectWorkflowInfolist`: tambah entri Detail Pekerjaan.
- [x] `ViewTransSalesOrderHd`: aksi header **Buat Project**, tampil bila Sales Order `open`, belum punya project, dan pengguna punya izin `Create:TransProjectHd`. Mengarah ke halaman Create Project dengan `?order=<id>`.
- [x] `TransSalesOrderHdInfolist`: bila project sudah ada, tampilkan nomor project sebagai tautan ke halaman View project.

## 6. Dokumentasi

- [x] `docs/filament-resource.md`: perbarui §4 (perintah generate memakai `--generate --soft-deletes --view`), §8 (grup navigasi), dan bagian form serta tabel `TransProjectHd`.

## Catatan Filament 5

- `Section::make()->columnSpanFull()` valid (dipakai di `MsProjectWorkflowForm`). Yang tidak ada adalah `columnSpanFull()` pada objek `Schema`.
- `ChartWidget::$heading` bukan properti static.
- Unduhan PDF dari aksi Livewire memakai `response()->streamDownload()`.

## Verifikasi

- Jalankan `php artisan route:clear` lebih dulu (cache rute lama menyembunyikan rute baru), lalu `php artisan route:list --path=dashboard/projects` menampilkan rute index, create, view, edit.
- `php -l` pada semua file, lalu `vendor/bin/pint --dirty --format agent`.
- Halaman **tidak** dibuka di browser, karena migration belum dijalankan dan halaman akan gagal membaca kolom baru. Sebutkan di laporan bahwa tampilan belum diperiksa.

## Selesai bila

PPIC dapat menjalankan alur project dari membuat project sampai Completed lewat UI serta mencatat dan menyelesaikan kendala, Teknis dapat mengubah status tahap dan mencatat kendala, dan super_admin dapat melakukan override pada tahap terkunci.

Verifikasi rute menemukan empat rute Project setelah melewati cache rute lama dengan `APP_ROUTES_CACHE` khusus proses. Tampilan browser belum diperiksa.
