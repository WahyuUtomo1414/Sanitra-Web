# Task 02 — Service Alur Konstruksi

**Tujuan:** menulis aturan bisnis Konstruksi di service, memakai ulang mesin Konsultan. Tidak ada aturan bisnis di halaman Filament.

**Acuan:** [bisnis-type/konstruksi.md §5](../../riwayat/bisnis-type/konstruksi.md) (KS-xx), pola `app/Services/Project/*` dan `ProjectMutation`.

**Pola wajib** (sama dengan Konsultan): satu use case satu service di `app/Services/Project/`, entry `execute()`, `DB::transaction` → `ProjectMutation::lockProject()` → guard → mutasi → recalc → log → `CheckTermReadyToBillService` → `CompleteProjectService`. Pelanggaran aturan = `DomainException` berpesan bahasa Indonesia; kesalahan input = `ValidationException::withMessages()`.

## 1. Peta service

| Service | Baru / Ubah | Paket | Dipanggil dari |
| --- | --- | --- | --- |
| `CheckConstructionStageService` | Baru | A | Aksi **Centang Selesai** |
| `UncheckConstructionStageService` | Baru | A | Aksi **Batal Centang** |
| `UpdateProjectStageStatusService` | Ubah | A | Menolak project Konstruksi |
| `OverrideLockedStageService` | Ubah | A | Override untuk Konstruksi: hanya `draft` ↔ `completed` |
| `CreateProjectFromSalesOrderService` | Ubah | B | Cabang Konstruksi → planning draft |
| `CreateProjectPlanningService` | Baru | B | Dari service di atas |
| `SaveProjectPlanningService` | Baru | B | Halaman Planning, tombol **Simpan Draft** |
| `FinalizeProjectPlanningService` | Baru | B | Halaman Planning, tombol **Finalisasi** |
| `ManageProjectStagesService` | Ubah | B | Menolak project yang punya planning final |
| `CheckPlanningPeriodService` | Baru | B | Dipanggil `EditTransProjectHd::handleRecordUpdate` (guard §3.5) |
| Halaman Edit Project (`EditTransProjectHd::handleRecordUpdate`) | Ubah | B | Menolak perubahan periode yang membuat planning keluar periode |
| `RecalculateProjectProgressService`, `CheckTermReadyToBillService`, `CompleteProjectService`, `CreateInvoiceFromTermsService`, `VoidInvoiceService`, `OpenProjectIssueService`, `ResolveProjectIssueService` | Pakai ulang | – | – |

Kurva S ada di [04-kurva-s.md](04-kurva-s.md).

## 2. Centang tahap [A]

### 2.1 `CheckConstructionStageService::execute(TransProjectDt $stage, ?string $completedDate, ?string $notes): TransProjectDt`

- [x] Validasi input: `completed_date` nullable `date`, `before_or_equal:today`; `notes` nullable `string`.
- [x] Dalam transaksi: `lockProject`; `ProjectMutation::ensureRunning($project)` (menolak Terkendala, Selesai, Dibatalkan — KS-07).
- [x] Guard: `$project->isConstruction()`, bila bukan → `DomainException('Centang tahap hanya untuk project Konstruksi.')`.
- [x] Lock tahap; guard `isLocked()` → `'Tahap sudah ditagih dan terkunci.'`; guard sudah dicentang → `'Tahap sudah dicentang.'`.
- [x] Update: `status_id` → `completed`, `checked_at` = `completed_date` atau hari ini, `checked_by` = `auth()->id()`, `notes` bila diisi.
- [x] `RecalculateProjectProgressService` → `ProjectMutation::record(..., ProjectMonitoringLogType::Status, before, after, progress, notes)` → `CheckTermReadyToBillService` → `CompleteProjectService`.

### 2.2 `UncheckConstructionStageService::execute(TransProjectDt $stage, string $reason): TransProjectDt`

- [x] `reason` wajib (trim), else `ValidationException::withMessages(['reason' => 'Alasan batal centang wajib diisi.'])` (KS-04).
- [x] Guard sama dengan 2.1 (Konstruksi, running, tidak terkunci); guard belum dicentang → `'Tahap belum dicentang.'`.
- [x] Update: `status_id` → `draft`, `checked_at` dan `checked_by` → null, `notes` = alasan.
- [x] Recalc → log `Status` dengan alasan → `CheckTermReadyToBillService` → `CompleteProjectService` (bisa mengembalikan project Selesai ke Berjalan; perilaku ini sudah ada).
- [x] Termin yang sudah Siap Ditagih tidak mundur (perilaku `CheckTermReadyToBillService` sekarang).

### 2.3 Penyesuaian service Konsultan

- [x] `UpdateProjectStageStatusService`: di awal transaksi, bila `$project->isConstruction()` → `DomainException('Project Konstruksi memakai centang tahap, bukan ubah status.')` (KS-02).
- [x] `OverrideLockedStageService::execute(..., ?string $completedDate = null)`: bila Konstruksi, `newStatus` hanya `Draft` atau `Completed`. Saat ke `Completed`: validasi `completed_date` `nullable|date|before_or_equal:today` (pesan `'Tanggal selesai tidak boleh di masa depan.'`), simpan `checked_at = completed_date ?? hari ini` dan `checked_by` (KS-03, sama dengan Centang Selesai). Saat ke `Draft`: kosongkan `checked_at` dan `checked_by`. Konsultan tidak berubah; parameter tanggal diabaikan. (Diperbaiki setelah review 21 November 2026: sebelumnya selalu hari ini.)

## 3. Planning [B]

Semua bagian ini berlaku untuk setiap project Konstruksi (flag `Features::constructionPlanning()` sempat dibuat lalu dihapus 21 November 2026).

> **Paket B:** termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

### 3.1 `CreateProjectFromSalesOrderService` (ubah)

- [x] Setelah project dibuat: bila `$project->isConstruction() && Features::constructionPlanning()`, panggil `CreateProjectPlanningService::execute($project, $workflows)` **sebagai ganti** `CreateProjectStagesService`. Selain itu, perilaku lama.
- [x] `checkTerms->execute($order, 0)` tetap dipanggil (KS-15).
- [x] Email project dibuat tetap dikirim.

### 3.2 `CreateProjectPlanningService::execute(TransProjectHd $project, Collection $workflows): TransProjectPlanningHd`

- [x] Buat planning HD: `version = 1`, status `draft`.
- [x] Salin tiap workflow ke planning DT: `project_workflow_id`, `sequence`, `work_name`, `work_detail`, `progress_weight`. Tanggal dibiarkan kosong.
- [x] Guard: project belum punya planning (unique `project_hd_id, version`).

### 3.3 `SaveProjectPlanningService::execute(TransProjectPlanningHd $planning, array $stages, ?string $notes): void`

Pola mengikuti `ManageProjectStagesService::execute()` (simpan seluruh isi repeater sekaligus, urutan sementara untuk menghindari bentrok unique).

- [x] Validasi tiap baris: `id` nullable integer distinct; `work_name` wajib maks 128; `work_detail` array of string maks 255; `progress_weight` integer 1–100; `start_date`, `end_date` nullable date; `end_date` ≥ `start_date` bila keduanya terisi; `notes` nullable.
- [x] Guard: project running; planning `draft` (`'Planning final tidak dapat diubah.'`).
- [x] Draf **boleh** disimpan dengan total bobot ≠ 100 atau tanggal kosong (agar PPIC bisa bekerja bertahap). Kelengkapan baru dipaksa saat finalisasi.
  Tambahan: tanggal yang sudah diisi harus di dalam periode project sejak Draft (sejalan dengan guard Edit Project di §3.5), pesan `"Tanggal Mulai pada tahap ke-3 berada di luar periode project."`.
- [x] Baris yang dihapus dari repeater dihapus (soft delete); baris baru `project_workflow_id = null`.
- [x] Simpan `notes` planning.

### 3.4 `FinalizeProjectPlanningService::execute(TransProjectPlanningHd $planning): TransProjectPlanningHd`

- [x] Dalam satu transaksi (KS-12): `lockProject`; lock planning; guard project running dan planning `draft`; guard project belum punya tahap pelaksanaan.
- [x] Validasi kelengkapan (KS-11), kumpulkan semua pesan:
  - minimal satu tahap; total bobot = 100;
  - setiap tahap punya `start_date` dan `end_date`, `end_date` ≥ `start_date`;
  - semua tanggal di dalam `project.start_date` – `project.end_date`.
  Pesan memakai nomor tahap, misalnya `"Tanggal Selesai pada tahap ke-3 berada di luar periode project."`.
- [x] Planning → `final`, `finalized_at = now()`, `finalized_by = auth()->id()`.
- [x] Buat `trans_project_dt` per tahap planning: `planning_dt_id`, `project_workflow_id`, `sequence`, `work_name`, `work_detail`, `progress_weight`, `start_date`, `end_date`, `editable = true`, status `draft`.
- [x] `ProjectMutation::record($project, null, ProjectMonitoringLogType::Planning, ..., 'Planning versi 1 difinalisasi.')`.
- [x] Recalc progress (tetap 0) dan `CheckTermReadyToBillService` dengan progress 0 (tidak mengubah apa pun, tetapi menjaga konsistensi).

### 3.5 Guard tambahan

- [x] `ManageProjectStagesService::execute()`, `reorderStages()`, `updateStage()`: bila `$project->hasFinalPlanning()` → `DomainException('Struktur tahap mengikuti planning final dan tidak dapat diubah.')` (KS-13). Catatan tahap tetap bisa diisi lewat centang/batal centang.
  Dijaga di `ensureStagesEditable()` untuk project Konstruksi yang punya planning. Planning masih Draft juga ditolak: `'Tahap pelaksanaan dibuat dari planning. Susun tahap di halaman Planning.'` (KS-15).
- [x] Edit project (halaman `EditTransProjectHd`, lewat service atau validasi di `handleRecordUpdate`): bila project punya planning (draft atau final) dan tanggal baru membuat tahap planning yang sudah bertanggal keluar periode → tolak dengan pesan yang menyebut tahap pertama yang bentrok.

## 4. Urutan pengujian manual yang diharapkan (untuk task 06)

1. (Hanya project Konstruksi lama tanpa planning; sejak flag dihapus, project baru selalu lewat langkah 5) 11 tahap tersalin → centang tahap 1 dan 2 → progress 10.
2. Batal centang tahap 2 tanpa alasan → ditolak; dengan alasan → progress 5.
3. Invoice termin → tahap dicentang terkunci → centang/batal centang ditolak → super admin override.
4. Catat kendala → centang ditolak → kendala selesai → centang lagi bisa.
5. Project Konstruksi baru tanpa tahap, planning Draft 11 baris → finalisasi gagal (tanggal kosong) → isi tanggal → finalisasi → 11 tahap pelaksanaan terbentuk → Sunting Struktur ditolak.

## Verifikasi

- `php -l` dan `vendor/bin/pint --dirty --format agent` pada file yang disentuh.
- Baca ulang: setiap service yang memutasi progress memanggil recalc, log, `CheckTermReadyToBillService`, dan `CompleteProjectService` dalam transaksi yang sama.

## Selesai bila

Seluruh aturan KS-02 s/d KS-15 dijaga di service, dan project Konsultan berperilaku persis seperti sebelumnya.
