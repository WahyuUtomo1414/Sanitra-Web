# Task 03 — Filament Resource

**Tujuan:** menyediakan halaman untuk membuat dan mengelola project. Halaman hanya memanggil service dari [02-service-flow.md](02-service-flow.md); tidak ada aturan bisnis di halaman.

**Acuan:** [filament-resource.md](../../filament-resource.md), [implementation/ui-conventions.md](../../implementation/ui-conventions.md).

**Contoh yang ditiru:** `app/Filament/Resources/TransSalesOrderHds/` (struktur resource transaksi, aksi kustom, halaman kustom) dan `app/Filament/Resources/MsClients/RelationManagers/DocumentsRelationManager.php` (unggah dokumen ke `ms_document`).

## 1. Sudah sesuai (jangan diubah)

- Master Workflow: validasi total bobot 100 cukup berupa teks bantuan di form; penolakan sudah dilakukan saat project dibuat.

## 2. Generate resource

Tabel `trans_project_hd` sudah ada di database, jadi `--generate` berjalan dan menghasilkan field dari kolom yang sudah ada. Migration baru belum dijalankan, tetapi task 01 tidak menambah kolom ke tabel ini, jadi hasilnya lengkap.

```bash
php artisan make:filament-resource TransProjectHd --generate --soft-deletes --view --panel=dashboard --no-interaction
```

- [ ] Jalankan perintah di atas. Hasilnya folder `app/Filament/Resources/TransProjectHds/` berisi `Pages/`, `Schemas/`, `Tables/`.
- [ ] Rapikan hasil generate mengikuti `TransSalesOrderHdResource`: `$navigationGroup = 'Project'`, `$navigationLabel = 'Project'`, `$modelLabel = 'Project'`, `$slug = 'projects'` (slug resource lain berbahasa Inggris, misalnya `sales-orders` dan `invoices`), ikon, dan `$recordTitleAttribute = 'code'`.
- [ ] Hapus dari form dan tabel hasil generate: kolom audit (`created_by`, `updated_by`, `deleted_by`) dan field yang diisi sistem.
- [ ] Hapus `DeleteAction`, `ForceDeleteAction`, dan `RestoreAction` beserta bulk action-nya. Project tidak dihapus dari UI.

## 3. Halaman

### 3.1 List

- [ ] Kolom: nomor, nama project, client, tipe project, PIC, progress (dengan `%`), status (badge dari `ProjectStatus::label()` dan `color()`), tanggal mulai, tanggal selesai.
- [ ] Filter: status, tipe project, rentang tanggal mulai.
- [ ] Export Excel mengikuti filter aktif: `ExportAction` dari `pxlrbt/filament-excel` di header halaman List, tiru `app/Filament/Resources/TransSalesOrderHds/Pages/ListTransSalesOrderHds.php`.

### 3.2 Create

- [ ] Field Sales Order: `Select` berisi Sales Order berstatus `open` yang belum punya project. Label opsi: `kode · nama client`. Bila halaman dibuka dengan query `?order=<id>`, Sales Order itu terpilih otomatis.
- [ ] Setelah Sales Order dipilih, tampilkan client, company, dan tipe project sebagai read-only.
- [ ] Field PIC: employee aktif dari company penerbit Sales Order.
- [ ] Field nama project, tanggal mulai, tanggal selesai (`DatePicker` dengan `native(false)`), catatan.
- [ ] Override `handleRecordCreation()` untuk memanggil `CreateProjectFromSalesOrderService`. Tangkap `DomainException`, tampilkan sebagai notifikasi bahaya, lalu `$this->halt()` (pola di `CreateTransSalesPayment`).
- [ ] Setelah berhasil, arahkan ke halaman View.

### 3.3 View

- [ ] Infolist: nomor, nama, Sales Order (tautan), client, company, tipe project, PIC, tanggal, progress, status, catatan.
- [ ] Bila project `blocked`, tampilkan subjudul `'Project terkendala. Selesaikan kendala untuk melanjutkan.'`.

### 3.4 Edit

- [ ] Hanya nama project, PIC, tanggal mulai dan selesai, serta catatan. Field lain read-only atau disembunyikan.
- [ ] Edit ditolak bila project `completed` atau `cancelled`: arahkan ke View dengan notifikasi peringatan (pola di `EditTransSalesInvoiceHd`).

## 4. Relation manager

Buat dengan `php artisan make:filament-relation-manager`. Lihat opsinya dengan `--help`. Tabel `trans_project_issue` dan kolom `work_detail` belum ada di database, jadi jangan mengandalkan `--generate` untuk relation manager: tulis kolom dan form-nya manual dari [01-model-migration.md](01-model-migration.md).

### 4.1 Tahap (`stages`)

- [ ] Tabel urut `sequence`: urutan, nama tahap, detail pekerjaan (dipotong, lengkap di modal detail), bobot, status (badge), tanggal mulai dan selesai, ikon gembok bila terkunci.
- [ ] Di atas tabel tampilkan total bobot dan progress project.
- [ ] Tidak ada `CreateAction`, `EditAction`, atau `DeleteAction` bawaan.
- [ ] Aksi baris **Ubah Status**: `Select` status dan `Textarea` catatan. Memanggil `UpdateProjectStageStatusService`. Tampil bila tahap tidak terkunci, project `on_progress`, dan pengguna punya izin `UpdateStageStatus:TransProjectHd`.
- [ ] Aksi baris **Override**: `Select` status dan `Textarea` alasan (wajib). Memanggil `OverrideLockedStageService`. Tampil bila tahap terkunci, project `on_progress`, dan pengguna punya izin `Override:TransProjectHd`.
- [ ] Aksi header **Sunting Struktur Tahap**: modal berisi `Repeater` yang terisi semua tahap (nama, detail, bobot, tanggal), dapat diurutkan, ditambah, dan dihapus. Memanggil `ManageProjectStagesService` dengan seluruh isi repeater. Tampil bila project `on_progress`, `hasBilledTerm()` salah, dan pengguna punya izin `ManageStages:TransProjectHd`.
- [ ] Setiap aksi menangkap `DomainException` dan menampilkannya sebagai notifikasi bahaya.

### 4.2 Kendala (`issues`)

- [ ] Tabel urut terbaru: tanggal kendala, uraian (dipotong), tahap terkait, status (badge), diselesaikan oleh, diselesaikan pada.
- [ ] Aksi header **Catat Kendala**: form berisi tanggal (bawaan hari ini), tahap terkait (opsional, pilihan dari tahap project), uraian (wajib), dan lampiran. Memanggil `OpenProjectIssueService`. Tampil bila project `on_progress` atau `blocked` dan pengguna punya izin `CreateIssue:TransProjectHd`.
- [ ] Lampiran di form **Catat Kendala**: `FileUpload` `multiple()`, disk `local`, visibilitas private, direktori `documents/project-issue/<id project>`, tipe PDF, JPG, PNG, maksimal 10 MB per file. Setelah kendala dibuat, simpan tiap file sebagai baris `ms_document` lewat `$issue->documents()->create([...])` dengan `name` = nama file asli dan `file_path`.
- [ ] Aksi baris **Selesaikan**: `Textarea` catatan penyelesaian (wajib). Memanggil `ResolveProjectIssueService`. Tampil bila kendala `open` dan pengguna lolos guard K-19.
- [ ] Aksi baris **Detail**: modal read-only berisi semua field dan daftar lampiran dengan tombol lihat atau unduh (tiru `DocumentsRelationManager` untuk tautan sementara file private).
- [ ] Tidak ada aksi ubah atau hapus.

### 4.3 Log Monitoring (`monitoring`)

- [ ] Read-only, urut terbaru: waktu, pengguna, tahap (tulis `'Project'` bila kosong), jenis log, status sebelum → sesudah, progress sebelum → sesudah, catatan.
- [ ] Tanpa aksi apa pun.

## 5. Halaman lain yang disesuaikan

- [ ] `MsProjectWorkflowForm`: tambah `Textarea::make('work_detail')` berlabel `'Detail Pekerjaan'` (3 baris, `columnSpanFull()`), di bawah field deskripsi.
- [ ] `MsProjectWorkflowInfolist`: tambah entri Detail Pekerjaan.
- [ ] `ViewTransSalesOrderHd`: aksi header **Buat Project**, tampil bila Sales Order `open`, belum punya project, dan pengguna punya izin `Create:TransProjectHd`. Mengarah ke halaman Create Project dengan `?order=<id>`.
- [ ] `TransSalesOrderHdInfolist`: bila project sudah ada, tampilkan nomor project sebagai tautan ke halaman View project.

## 6. Dokumentasi

- [ ] `docs/filament-resource.md`: perbarui §4 (perintah generate memakai `--generate --soft-deletes --view`), §8 (grup navigasi), dan bagian form serta tabel `TransProjectHd`.

## Catatan Filament 5

- `Section::make()->columnSpanFull()` valid (dipakai di `MsProjectWorkflowForm`). Yang tidak ada adalah `columnSpanFull()` pada objek `Schema`.
- `ChartWidget::$heading` bukan properti static.
- Unduhan PDF dari aksi Livewire memakai `response()->streamDownload()`.

## Verifikasi

- `php artisan route:list --path=dashboard/projects` menampilkan rute index, create, view, edit.
- `php -l` pada semua file, lalu `vendor/bin/pint --dirty --format agent`.
- Halaman **tidak** dibuka di browser, karena migration belum dijalankan dan halaman akan gagal membaca kolom baru. Sebutkan di laporan bahwa tampilan belum diperiksa.

## Selesai bila

Pengguna Teknis dapat menjalankan alur project dari membuat project sampai Completed lewat UI, mencatat dan menyelesaikan kendala, dan Owner dapat melakukan override pada tahap terkunci.
