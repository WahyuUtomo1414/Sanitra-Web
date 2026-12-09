# Task 02 — Service Alur Project

**Tujuan:** menaruh seluruh aturan bisnis project di `app/Services/Project/`. Halaman Filament di task 03 hanya memanggil service ini.

**Acuan:** aturan K-01 sampai K-22 di [bisnis-type/konsultan.md §3](../../riwayat/bisnis-type/konsultan.md). Pola service: [filament-lifecycle-hook.md](../../riwayat/filament-lifecycle-hook.md). Contoh nyata: `app/Services/SalesOrder/CloseOrderService.php`.

## Konvensi wajib

- Setiap service punya satu method publik `execute()`, berjalan di dalam `DB::transaction`.
- Guard ditulis di dalam transaction setelah baris dikunci dengan `lockForUpdate()`.
- Pelanggaran aturan dilempar sebagai `DomainException` berpesan Indonesia. Kesalahan input form memakai `ValidationException::withMessages()`. Kunci pesannya tidak cocok dengan field di modal Filament, jadi halaman pemanggil wajib menangkapnya dan menampilkannya sebagai notifikasi (lihat task 03).
- Id status dicari lewat `MsStatus` dengan `type`, `code`, `active = true` (lihat method `statusId()` di `ConfirmPaymentService`).
- Notifikasi dikirim lewat `DB::afterCommit()`.
- **Urutan kunci** untuk mencegah deadlock: Sales Order → Project → Tahap → Termin.

## 1. Sudah sesuai (jangan diubah)

- `CheckTermReadyToBillService` (K-11).
- Penguncian tahap Completed di `CreateInvoiceFromTermsService` (K-06).
- Notifikasi project dibuat di `CreateProjectFromSalesOrderService` (K-16).

## 2. Service yang diubah

### 2.1 `Project/CreateProjectFromSalesOrderService`

- [x] Hapus guard `hasPaidDownPayment()` beserta method-nya, dan `use` yang tidak terpakai lagi (K-01).
- [x] Pemanggilan `$this->checkTerms->execute($order, 0)` tetap ada. Ini yang membuat termin threshold 0 menjadi Ready to Bill.

### 2.2 `Project/CreateProjectStagesService`

- [x] Tambah `'work_detail' => $workflow->work_detail` saat membuat tahap (K-02).

### 2.3 `Invoice/VoidInvoiceService`

- [x] Hapus penolakan `'Pembatalan invoice project belum tersedia pada fase ini.'`.
- [x] Setelah termin dikembalikan ke Ready to Bill: bila invoice punya project dan project itu tidak punya invoice lain yang statusnya bukan `void`, set `editable = true` untuk semua tahap project (K-12).

### 2.4 `Payment/ConfirmPaymentService`

- [x] Setelah termin menjadi Paid, panggil `CompleteProjectService` (3.5) untuk project milik Sales Order, bila ada.

### 2.5 `SalesOrder/CloseOrderService`

- [x] Project dibatalkan bila statusnya `on_progress` **atau** `blocked` (K-22).
- [x] Service ini tetap untuk penutupan manual. Penutupan otomatis ditangani 3.5.

## 3. Service baru di `app/Services/Project/`

### 3.1 `UpdateProjectStageStatusService`

`execute(TransProjectDt $stage, ProjectStageStatus $newStatus, ?string $notes = null): TransProjectDt`

- [x] Guard: project berstatus `on_progress`. Bila `blocked`, tolak dengan `'Project sedang terkendala. Selesaikan kendala sebelum mengubah tahap.'` (K-18). Status lain: `'Project tidak sedang berjalan.'`.
- [x] Guard: tahap tidak terkunci. Bila terkunci: `'Tahap sudah ditagih dan terkunci.'`.
- [x] Guard: status baru berbeda dari status sekarang.
- [x] Catatan wajib bila status baru `blocked` (K-09).
- [x] Catatan wajib bila status dimundurkan (K-08). Urutan maju: `draft` → `on_progress` → `completed`; `blocked` setara `on_progress`. Mundur berarti pindah ke urutan lebih rendah, misalnya `completed` → `on_progress` atau `on_progress` → `draft`.
- [x] Simpan status; bila ada catatan, simpan ke `notes` tahap.
- [x] Panggil `RecalculateProjectProgressService` (3.4).
- [x] Tulis satu baris `trans_project_monitoring`: `log_type = status`, status sebelum dan sesudah, progress sebelum dan sesudah, catatan, `created_by` (K-10).
- [x] Panggil `CheckTermReadyToBillService` dengan progress baru (K-11).
- [x] Panggil `CompleteProjectService` (3.5).

### 3.2 `ManageProjectStagesService`

`execute(TransProjectHd $project, array $stages): void` — menerima **seluruh** daftar tahap sekaligus.

Bentuk tiap elemen: `id` (nullable, kosong untuk tahap baru), `work_name`, `work_detail`, `progress_weight`, `start_date`, `end_date`. Urutan array menjadi `sequence` (mulai 1).

- [x] Guard: project `on_progress` (K-18 untuk `blocked`).
- [x] Guard: `hasBilledTerm()` salah. Bila benar: `'Struktur tahap tidak dapat diubah setelah ada termin yang ditagih.'` (K-04).
- [x] Validasi: `work_name` wajib maksimal 128 karakter; `progress_weight` bilangan bulat 1–100; minimal satu tahap; `end_date` tidak sebelum `start_date`.
- [x] Validasi: total `progress_weight` sama dengan 100. Bila tidak: `'Total bobot tahap harus 100%.'` (K-05).
- [x] Tahap yang ada di database tetapi tidak ada di array → dihapus (soft delete). Tolak bila tahap itu `completed` atau terkunci: `'Tahap yang sudah selesai tidak dapat dihapus.'`.
- [x] Tahap `completed`: bobotnya tidak boleh diubah (`'Bobot tahap yang sudah selesai tidak dapat diubah.'`); nama, detail, dan urutan boleh.
- [x] Tahap baru: `project_workflow_id = null`, status `draft`, `editable = true`.
- [x] Karena ada unique `(project_hd_id, sequence)`, tulis ulang `sequence` dalam dua langkah: pertama geser semua ke nilai sementara (misalnya `sequence + 1000`), lalu set nilai final.
- [x] Panggil `RecalculateProjectProgressService`. Bila progress berubah, panggil `CheckTermReadyToBillService`.

### 3.3 `OverrideLockedStageService`

`execute(TransProjectDt $stage, ProjectStageStatus $newStatus, string $reason): TransProjectDt`

- [x] Guard: `Gate::authorize('Override:TransProjectHd')` (K-07).
- [x] Guard: project `on_progress` (K-18).
- [x] Guard: tahap memang terkunci. Bila tidak: `'Tahap tidak terkunci; gunakan Ubah Status.'`.
- [x] Alasan wajib dan tidak boleh kosong.
- [x] Ubah status, hitung ulang progress, tulis log monitoring `log_type = override` dengan alasan.
- [x] `editable` tetap `false`.
- [x] Panggil `CheckTermReadyToBillService` dan `CompleteProjectService`.

### 3.4 `RecalculateProjectProgressService`

`execute(TransProjectHd $project): array{before: int, after: int}`

- [x] Progress = jumlah `progress_weight` tahap berstatus `completed` yang belum dihapus (K-03).
- [x] Simpan ke `progress_percentage` dan kembalikan nilai sebelum dan sesudah.

### 3.5 `CompleteProjectService`

`execute(TransProjectHd $project): void`

- [x] Progress 100 dan project `on_progress` → project `completed`.
- [x] Progress di bawah 100 dan project `completed` → project kembali `on_progress`. Cabang ini hanya pengaman: project `completed` bersifat final, karena aksi tahap (3.1, 3.3) menolak project yang tidak `on_progress`. Sales Order tetap Berjalan sampai semua termin lunas.
- [x] Project `completed` dan seluruh termin Sales Order berstatus `paid` → Sales Order `closed` dengan `close_reason = OrderCloseReason::Completed`, `close_notes` kosong (K-13).
- [x] Tidak melakukan apa pun bila project `blocked` atau `cancelled`.

### 3.6 `OpenProjectIssueService`

`execute(TransProjectHd $project, array $data): TransProjectIssue` — `$data`: `issue_date`, `description`, `project_dt_id` (nullable).

- [x] Guard: project `on_progress` atau `blocked`. Selain itu: `'Kendala hanya dapat dicatat pada project yang sedang berjalan.'` (K-17).
- [x] Validasi: `issue_date` wajib; `description` wajib; `project_dt_id`, bila diisi, harus tahap milik project ini.
- [x] Buat kendala berstatus `open`.
- [x] Bila project `on_progress` → ubah menjadi `blocked`, lalu tulis log monitoring: `log_type = status`, `project_dt_id = null`, status sebelum `project.on_progress` dan sesudah `project.blocked`, progress sebelum dan sesudah sama, catatan berisi uraian kendala.

### 3.7 `ResolveProjectIssueService`

`execute(TransProjectIssue $issue, string $resolutionNotes): TransProjectIssue`

- [x] Guard hak: pengguna punya izin `ResolveIssue:TransProjectHd` (role PPIC atau `super_admin`). Bila tidak: `'Kendala hanya dapat diselesaikan PPIC atau Owner.'` (K-19).
- [x] Guard: kendala berstatus `open` (K-21).
- [x] `resolution_notes` wajib dan tidak boleh kosong.
- [x] Isi `resolved_at = now()`, `resolved_by = auth()->id()`, status `resolved`.
- [x] Bila project tidak punya kendala `open` lain dan berstatus `blocked` → kembali `on_progress`, dan tulis log monitoring seperti 3.6 dengan arah sebaliknya dan catatan berisi catatan penyelesaian (K-20).

Nama role ada di `App\Enums\RoleName`.

## 4. Penjaga di model

- [x] `TransProjectIssue`: tolak perubahan pada kendala yang sudah `resolved` lewat event `updating` (pola seperti `TransProjectMonitoring::booted()`), kecuali perubahan yang berasal dari proses penyelesaian itu sendiri. Cara sederhana: tolak bila status **asal** (`getOriginal('status_id')`) sudah `resolved`.

## 5. Dokumentasi

- [x] `docs/filament-lifecycle-hook.md` §6.2: perbarui daftar service Project.

## Verifikasi

- `php -l` pada semua file service, lalu `vendor/bin/pint --dirty --format agent`.
- `grep -rn "hasPaidDownPayment" app` tidak menghasilkan apa pun.
- Periksa dengan membaca kode bahwa setiap service di bagian 3 mengunci baris sesuai urutan kunci di atas.

## Selesai bila

Seluruh alur di [bisnis-type/konsultan.md §1](../../riwayat/bisnis-type/konsultan.md) dan alur kendala dapat dijalankan hanya dengan memanggil service.
