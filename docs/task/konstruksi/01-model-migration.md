# Task 01 — Model dan Migration

**Tujuan:** menyiapkan skema checklist tahap (paket A) dan tabel planning (paket B). Semua perubahan dibuat sebagai migration baru; jangan mengubah migration lama.

> Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.

**Acuan:** [bisnis-type/konstruksi.md §3](../../riwayat/bisnis-type/konstruksi.md). Contoh pola: `database/migrations/2026_11_15_021934_create_trans_project_issue_table.php` (trait `TransactionTableColumns`).

## 1. Kolom checklist di `trans_project_dt` [A]

- [x] Migration `add_checklist_columns_to_trans_project_dt_table`:

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `checked_at` | `date`, nullable, setelah `end_date` | Tanggal pekerjaan selesai (realisasi) |
| `checked_by` | FK → `users`, nullable | Pengguna yang mencentang |

- [x] Tidak membuat kolom `is_checked`. Centang = status `completed` (keputusan teknis no. 2).
- [x] `TransProjectDt`: cast `'checked_at' => 'date'`; relasi `checkedBy(): BelongsTo` ke `User`; helper `isChecked(): bool` (status `completed`).

## 2. Kolom asal planning di `trans_project_dt` [B]

- [x] Migration `add_planning_dt_id_to_trans_project_dt_table`: `planning_dt_id` FK → `trans_project_planning_dt`, nullable, tanpa aksi `onDelete` (planning final tidak pernah dihapus). Jalankan setelah tabel planning dibuat (urutan timestamp).
- [x] `TransProjectDt`: relasi `planningStage(): BelongsTo`.

Kolom paket A dan B sengaja dipisah ke dua migration supaya paket A bisa dirilis tanpa tabel planning.

## 3. Tabel planning [B]

> Paket B: termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

- [x] `create_trans_project_planning_hd_table` (trait `TransactionTableColumns`, termasuk `status_id`):

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `project_hd_id` | FK → `trans_project_hd` | Wajib |
| `version` | `unsignedSmallInteger`, default 1 | Nomor baseline |
| `finalized_at` | datetime, nullable | |
| `finalized_by` | FK → `users`, nullable | |
| `notes` | text, nullable | |
| kolom audit + `status_id` | `$this->addAuditColumns($table)` | Tipe status `planning` |

Unique `(project_hd_id, version)`.

- [x] `create_trans_project_planning_dt_table` (trait kolom audit tanpa status):

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `planning_hd_id` | FK → `trans_project_planning_hd` | Wajib |
| `project_workflow_id` | FK → `ms_project_workflow`, nullable | Kosong untuk tahap tambahan |
| `sequence` | `unsignedSmallInteger` | Unique `(planning_hd_id, sequence)` |
| `work_name` | `string(128)` | |
| `work_detail` | `json`, nullable | Daftar poin, sama dengan tahap |
| `progress_weight` | `unsignedTinyInteger` | 1–100 |
| `start_date` | date, nullable | Wajib saat finalisasi; nullable agar draf bisa disimpan bertahap |
| `end_date` | date, nullable | Idem |
| `notes` | text, nullable | |
| kolom audit | | |

Periksa pola kolom audit di migration `trans_project_dt` untuk memilih trait yang tepat (dengan atau tanpa `status_id`).

## 4. Enum dan status [A][B]

> Paket B: termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

- [x] [B] `app/Enums/StatusType.php`: tambah `case Planning = 'planning';`.
- [x] [B] `app/Enums/Status/PlanningStatus.php` mengikuti pola `ProjectIssueStatus`: `Draft = 'draft'` (label `'Draft'`, warna `'gray'`), `Final = 'final'` (label `'Final'`, warna `'success'`).
- [x] [B] `database/seeders/StatusSeeder.php`: daftarkan `PlanningStatus::class`. Jumlah status aktif menjadi 31 untuk 10 tipe; perbarui angka di `docs/database.md` §4.12 dan `docs/testing-safety.md` §5.
  Angka di `docs/bisnis-flow/full-flow.md` dan `docs/implementation/` (29 status) belum diubah karena `StatusSeeder` belum dijalankan.
- [x] [B] `app/Enums/ProjectMonitoringLogType.php`: tambah `Planning = 'planning'` (label `'Finalisasi Planning'`).

## 5. Model [B]

> Paket B: termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

- [x] `TransProjectPlanningHd` (`--factory`): trait `AuditedBySoftDelete`, `HasFactory`, `SoftDeletes`; `$table`, `$guarded = ['id']`; cast `finalized_at` datetime; relasi `project()`, `stages()` (HasMany ke DT, urut `sequence`), `status()`, `finalizedBy()`; helper `isFinal(): bool`, `totalWeight(): int`.
- [x] `TransProjectPlanningDt` (`--factory`): cast `work_detail` array, `start_date`/`end_date` date, `progress_weight` integer; relasi `planning()`, `workflow()`, `executionStage()` (HasOne ke `TransProjectDt` lewat `planning_dt_id`); helper `durationDays(): int`.
- [x] `TransProjectHd`: relasi `planning(): HasOne` (versi terbaru) dan helper `hasFinalPlanning(): bool`.
- [x] Log aktivitas: pakai trait `LogsMasterActivity` bila model transaksi lain memakainya (cek `TransSalesQuotationHd`).
  Tidak dipasang: `TransSalesQuotationHd` memakainya, tetapi model project (`TransProjectHd`, `TransProjectDt`, `TransProjectIssue`) tidak; planning mengikuti model project. Jejak finalisasi dicatat di log monitoring `planning`.

## 6. Factory [A][B]

- [x] `TransProjectDtFactory`: state `checked()` (status `completed`, `checked_at`, `checked_by`).
- [x] Factory planning HD/DT (paket B): planning Draft dengan tahap yang total bobotnya 100 dan tanggal di dalam periode project.

## 7. Dokumentasi

- [x] `docs/database.md`: §4.19 (`trans_project_dt` kolom baru) **sudah diperbarui untuk paket A**; bagian baru `trans_project_planning_hd` dan `trans_project_planning_dt`, §4.12 status `planning` (paket B).

## Verifikasi

- `php artisan migrate:status`: migration baru `Pending`.
- Baca ulang tiap migration: `down()` membalik `up()`, foreign key dipertahankan.
- `php -l` dan `vendor/bin/pint --dirty --format agent`.

## Selesai bila

Model mengenali kolom checklist dan tabel planning; migration paket A dapat dijalankan tanpa migration paket B.
