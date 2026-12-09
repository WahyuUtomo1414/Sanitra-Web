# Task 01 — Model dan Migration

**Tujuan:** menyesuaikan skema dan model project untuk Konsultan dan kendala project. Tabel `trans_project_hd`, `trans_project_dt`, dan `trans_project_monitoring` sudah ada dan sudah dijalankan, jadi semua perubahan dibuat sebagai **migration baru**. Jangan mengubah file migration lama.

> **Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.** Pemilik project yang menjalankannya.

**Acuan:** [bisnis-type/konsultan.md §2 dan §4](../../riwayat/bisnis-type/konsultan.md).

> **Pembaruan 15 November 2026:** kolom `work_detail` di `ms_project_workflow` dan `trans_project_dt` diubah dari `text` menjadi `json` berisi daftar poin (array string) langsung di dua migration asli (`021931` dan `021932`). Migration konversi sekali pakai untuk database lokal yang sudah terlanjur `text` sudah dijalankan lalu dihapus. Alasannya: tipe Konstruksi nanti memakai detail berbentuk checklist. Model memakai cast `array`; form memakai `App\Filament\Forms\Components\PointListTextarea` (satu baris = satu poin). Uraian `text` di bawah disimpan sebagai riwayat.
>
> **Dicek 21 November 2026:** kedua migration berisi `$table->json('work_detail')` dan `php artisan migrate:status` menunjukkan semua migration 15 November berstatus `Ran`. Catatan "Migration baru belum dijalankan" di [work/2026-11-15.md](../../riwayat/work/2026-11-15.md) adalah kondisi saat catatan itu ditulis.

## 1. Sudah sesuai (jangan diubah)

- `trans_project_hd`: semua kolom, `order_hd_id` unique.
- `trans_project_dt`: `sequence`, `work_name`, `progress_weight`, `start_date`, `end_date`, `notes`, `editable`, unique `(project_hd_id, sequence)`.
- Enum `ProjectStageStatus`, `TermStatus`, `OrderCloseReason`.
- `TransProjectDtObserver` (catatan wajib saat status tahap Terkendala).
- `AutoCodePrefix::TransProjectHd` (`PRO`).

## 2. Migration perubahan kolom

Buat dengan `php artisan make:migration <nama> --no-interaction`. Contoh pola migration yang memakai trait kolom audit: `database/migrations/2026_10_11_163139_create_trans_project_dt_table.php`.

- [x] `add_work_detail_to_ms_project_workflow_table`: tambah `work_detail` (sekarang `json`, nullable; semula `text`) setelah `description`.
- [x] `update_trans_project_dt_for_manual_stages`: tambah `work_detail` (sekarang `json`, nullable; semula `text`) setelah `work_name`; ubah `project_workflow_id` menjadi nullable.
- [x] `make_project_dt_nullable_on_trans_project_monitoring`: ubah `project_dt_id` menjadi nullable.

Saat mengubah kolom foreign key menjadi nullable, pertahankan constraint foreign key-nya.

## 3. Migration tabel kendala

- [x] `create_trans_project_issue_table` dengan trait `App\Traits\TransactionTableColumns`:

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `project_hd_id` | FK → `trans_project_hd` | Wajib |
| `project_dt_id` | FK → `trans_project_dt`, nullable | Tahap terkait |
| `issue_date` | date | Tanggal kendala |
| `description` | text | Uraian kendala |
| `resolved_at` | datetime, nullable | |
| `resolved_by` | FK → `users`, nullable | |
| `resolution_notes` | text, nullable | |
| kolom audit | `$this->addAuditColumns($table)` | Termasuk `status_id` |

Index: `(project_hd_id, status_id)`.

Lampiran **tidak** disimpan di tabel ini; lihat bagian 6.


## 4. Enum

- [x] `app/Enums/StatusType.php`: tambah `case ProjectIssue = 'project_issue';`.
- [x] `app/Enums/Status/ProjectStatus.php`: tambah `case Blocked = 'blocked';` dengan label `'Terkendala'` dan warna `'warning'`. Letakkan setelah `OnProgress`.
- [x] Buat `app/Enums/Status/ProjectIssueStatus.php` mengikuti pola `ProjectStatus`: `Open = 'open'` (label `'Terbuka'`, warna `'warning'`), `Resolved = 'resolved'` (label `'Terselesaikan'`, warna `'success'`), `type()` mengembalikan `StatusType::ProjectIssue`.
- [x] Buat `app/Enums/ProjectMonitoringLogType.php`: `Status = 'status'`, `Override = 'override'`, `Rework = 'rework'`, dengan `label()` (`'Perubahan Status'`, `'Override'`, `'Pekerjaan Ulang'`).
- [x] `database/seeders/StatusSeeder.php`: tambah `ProjectIssueStatus::class` ke daftar kelas enum.

## 5. Model

- [x] `TransProjectDt`: tambah cast `'progress_weight' => 'integer'`, `'sequence' => 'integer'`.
- [x] `TransProjectDt`: method `isLocked(): bool` (mengembalikan `! $this->editable`) dan `isManual(): bool` (`project_workflow_id === null`).
- [x] `TransProjectHd`: tambah cast `'progress_percentage' => 'integer'`.
- [x] `TransProjectHd`: relasi `issues(): HasMany` ke `TransProjectIssue`.
- [x] `TransProjectHd`: method `hasBilledTerm(): bool` — benar bila ada termin milik Sales Order project ini berstatus `invoiced` atau `paid`.
- [x] `TransProjectHd`: method `hasOpenIssue(): bool`.
- [x] `TransProjectMonitoring`: tambah cast `'log_type' => ProjectMonitoringLogType::class`.
- [x] Buat model `TransProjectIssue` (`php artisan make:model TransProjectIssue --factory --no-interaction`) mengikuti pola `TransProjectHd`: trait `AuditedBySoftDelete`, `HasFactory`, `SoftDeletes`; `$table = 'trans_project_issue'`; `$guarded = ['id']`; cast `issue_date` ke `date` dan `resolved_at` ke `datetime`; relasi `project()`, `stage()` (ke `TransProjectDt` lewat `project_dt_id`), `status()`, `resolvedBy()` (ke `User`), `documents()`.
- [x] `MsProjectWorkflow` memakai `$guarded = ['id']`, jadi kolom `work_detail` tidak perlu didaftarkan.

## 6. Lampiran kendala lewat `ms_document`

Pola yang ditiru: relasi `documents()` di `app/Models/MsClient.php`.

- [x] `TransProjectIssue::documents()`: `morphMany(MsDocument::class, 'reference', 'ref_type', 'ref_id')`.
- [x] `app/Providers/AppServiceProvider.php` → `Relation::morphMap()`: tambah `'project_issue' => TransProjectIssue::class`.

## 7. Factory dan seeder

- [x] `TransProjectDtFactory`: tambah `work_detail`.
- [x] `TransProjectIssueFactory`: definisi dasar kendala terbuka.
- [x] `database/seeders/ProjectSeeder.php`: tambah elemen ketiga (detail pekerjaan) pada tiap tahap workflow Konsultan dan simpan ke `work_detail`. Isi sementara boleh string kosong; isi final dari Sanitra.

## 8. Dokumentasi

- [x] `docs/database.md`: perbarui §4.6 (`ms_project_workflow`), §4.12 (status), §4.19 (`trans_project_dt`), §4.20 (`trans_project_monitoring`), dan tambah bagian baru untuk `trans_project_issue`.

## Verifikasi

- `php artisan migrate:status` menampilkan semua migration baru berstatus `Pending` (terbaca, belum dijalankan).
- Baca ulang tiap migration: kolom dan tipe sama dengan tabel di file ini, dan `down()` membalik `up()`.
- Enum `ProjectStatus` berisi `on_progress,blocked,completed,cancelled`; `ProjectIssueStatus` berisi `open,resolved`.
- `php -l` dan `vendor/bin/pint --dirty --format agent`.

## Selesai bila

Semua file migration baru tersedia dan belum dijalankan, dan model, enum, serta factory mengenali kolom dan tabel baru.

Verifikasi statis selesai. `migrate:status` tidak dijalankan karena instruksi sesi melarang perintah migration. Nilai log lama `status_change` dinormalisasi dalam file migration agar dapat dibaca oleh enum.
