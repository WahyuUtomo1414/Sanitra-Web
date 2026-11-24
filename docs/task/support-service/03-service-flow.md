# Task 03 — Service Alur Support Service

**Tujuan:** menulis semua aturan bisnis Support Service di service (`app/Services/ServiceContract/`), bukan di halaman Filament.

**Pola wajib** (sama dengan Konsultan/Konstruksi): satu use case satu service, entry `execute()`, `DB::transaction` → lock → guard → mutasi → log. Pelanggaran aturan = `DomainException` berpesan bahasa Indonesia; kesalahan input = `ValidationException::withMessages()`.

## 0. Peta service

| Service | Baru / Ubah | Dipanggil dari |
| --- | --- | --- |
| `CreateServiceContractService` | Baru | Halaman Buat Kontrak |
| `UpdateServiceContractService` | Baru | Halaman Ubah Kontrak (sebelum periode pertama berjalan) |
| `ManageContractOperatorsService` | Baru | Relation manager Operator |
| `ActivateServicePeriodsService` | Baru | Job harian `service:activate-periods` |
| `StartDailyReportService` | Baru | Halaman LKH operator, tombol **Isi LKH** |
| `SaveDailyReportService` | Baru | Simpan otomatis/Draft di halaman LKH |
| `SubmitDailyReportService` | Baru | Tombol **Kirim** |
| `VerifyDailyReportService` / `RejectDailyReportService` | Baru | Supervisor |
| `BuildMaintenanceReportService` | Baru | Data PDF Laporan Pemeliharaan (task 06) |
| `CloseServicePeriodService` | Baru | Aksi **Tutup Periode** |
| `SendRenewalRemindersService` | Baru | Job harian `service:renewal-reminders` |
| `CheckTermReadyToBillService` | Ubah | Lewati termin SO Support Service |
| `QuotationReadinessService`, `ManageQuotationTermsService`, `TermScheduleRules` | Ubah | Aturan termin bulanan |
| `OpenProjectIssueService`, `ResolveProjectIssueService` | Ubah | Finance/Teknis, role pembuat |
| `CreateProjectFromSalesOrderService`, `CompleteProjectService`, `RecalculateProjectProgressService` | Ubah | Project tanpa tahap, progres dari periode |

## 1. Termin bulanan di quotation dan SO

- [ ] `TermScheduleRules` dan `QuotationReadinessService`: untuk quotation beralur kerja Support Service, **lewati aturan "threshold tidak dobel"** dan wajibkan threshold 0 untuk semua termin; total tetap 100%. Jumlah termin minimal 12.
- [ ] `ManageQuotationTermsService`: sama; threshold otomatis 0 dan field Threshold disembunyikan di form termin quotation Support Service.
- [ ] [Q1] Validasi persentase desimal (`decimal:0,2`, 0,01–100) bila kolom diubah; `RecalculateQuotationService::termAmounts()` sudah memberi sisa pembulatan ke termin terakhir.
- [ ] `CheckTermReadyToBillService::execute()`: bila order milik project Support Service → kembalikan 0 tanpa mengubah termin (pemicunya aktivasi periode, §3).

## 2. Kontrak

### 2.1 `CreateServiceContractService::execute(TransProjectHd $project, array $data): TransServiceContract`

- [ ] Validasi: `location` wajib; `service_type` enum; `service_days` wajib tepat 3 hari unik 1–7 bila `half`, kosong bila `full`; `transaction_date` tanggal; `start_date` tanggal 1 dan tidak sebelum bulan `transaction_date`; `end_date` tanggal terakhir bulan; `supervisor_employee_id` nullable exists; `operators` minimal 1 dengan tepat satu `is_primary`.
- [ ] Guard: project beralur kerja Support Service (`isSupportService()`), status Berjalan, belum punya kontrak (`DomainException('Project ini sudah memiliki kontrak layanan.')`).
- [ ] Hitung `period_count` = jumlah bulan `start_date`..`end_date`; tolak bila < 12 (`'Masa kontrak minimal 12 bulan.'`).
- [ ] Ambil termin SO urut `sequence`; tolak bila jumlah ≠ `period_count` (`'Jumlah termin sales order (x) harus sama dengan jumlah bulan kontrak (y).'`).
- [ ] Simpan kontrak: `code` dari `GenerateCodeService` (`SVC`), status `active`, `renewal_reminder_date = end_date − 3 bulan` (`subMonthsNoOverflow`).
- [ ] Buat operator.
- [ ] Buat semua periode: `period_no` 1..n, `start_date` = awal bulan ke-n, `end_date` = akhir bulan, `sales_term_id` = termin urutan ke-n, status `scheduled`.
- [ ] Bila `start_date` ≤ hari ini, panggil `ActivateServicePeriodsService` untuk kontrak ini agar periode bulan berjalan langsung aktif.

### 2.2 `UpdateServiceContractService`

- [ ] Lokasi, Half Service days, supervisor, catatan selalu boleh diubah. Tanggal, jenis layanan, dan jumlah periode hanya boleh diubah selama semua periode masih `scheduled` (periode dibuat ulang).

### 2.3 `ManageContractOperatorsService`

- [ ] Tambah, akhiri tugas (`end_date`), ganti operator utama. Tepat satu operator utama aktif. Operator yang sudah mengisi LKH tidak dihapus, hanya diakhiri tugasnya.
- [ ] Peringatan (bukan blokir) bila employee operator belum punya akun user.

## 3. Aktivasi periode (tagih di awal)

### `ActivateServicePeriodsService::execute(?CarbonInterface $today = null, ?TransServiceContract $contract = null): int`

- [ ] Ambil periode `scheduled` dengan `start_date` ≤ hari ini, kontrak `active` (opsional satu kontrak). Lock.
- [ ] Untuk tiap periode: status → `running`; termin `sales_term_id` → `ready_to_bill` bila masih `pending` (lewati bila sudah ada invoice aktif, pola `CheckTermReadyToBillService`); kirim `NotifyTermReadyToBillService` setelah commit.
- [ ] **Tetap berjalan walau project Terkendala** (termin tetap ditagih selama hold, keputusan no. 15).
- [ ] Idempoten: menjalankan dua kali di hari yang sama tidak mengubah apa pun.

## 4. Lembar Kerja Harian

### 4.1 `StartDailyReportService::execute(TransServiceContract $contract, CarbonInterface $date, MsEmployee $operator): TransServiceDailyHd`

- [ ] Guard: `ProjectMutation::ensureRunning($project)` (hold → `'Layanan sedang ditangguhkan. LKH tidak dapat diisi.'`); tanggal di dalam periode `running` yang belum ditutup; tanggal hari layanan (`isServiceDay`); [Q3] tanggal tidak di masa depan dan paling lama 3 hari ke belakang; operator bertugas pada tanggal itu.
- [ ] Bila LKH tanggal itu sudah ada → kembalikan yang ada (tidak membuat ganda; unique `(contract_id, report_date)`).
- [ ] Buat HD `draft` dan DT dari semua grup/pekerjaan master aktif (salin `section`, `group_name`, `group_sequence`, `is_single_row`, `task_name`, `sequence`).

### 4.2 `SaveDailyReportService::execute(TransServiceDailyHd $report, array $data): TransServiceDailyHd`

- [ ] Hanya `draft` atau `rejected`, dan hanya oleh operator LKH itu (atau Super Admin).
- [ ] Simpan `condition`, `work_status`, `remarks` per baris; tambah/hapus baris Lain-lain (`section = D`, `checklist_dt_id` null); `notes`. Data boleh belum lengkap.

### 4.3 `SubmitDailyReportService`

- [ ] Semua baris punya `condition` dan `work_status`; `remarks` wajib bila K atau R (`'Keterangan wajib diisi untuk pekerjaan berkondisi Kurang atau Rusak: …'`).
- [ ] Guard hold dan periode belum ditutup. Status → `submitted`, `submitted_at`.

### 4.4 `VerifyDailyReportService` / `RejectDailyReportService`

- [ ] Hanya `submitted`. Verifikasi: status `verified`, `verified_by`, `verified_at`. Tolak: alasan wajib, status `rejected`, `rejected_reason`; operator bisa memperbaiki dan mengirim ulang.
- [ ] Guard hold dan periode belum ditutup.

## 5. Tutup periode

### `CloseServicePeriodService::execute(TransServicePeriod $period, UploadedFile|string $signedFile, array $data): TransServicePeriod`

- [ ] Guard: status `running`; `end_date` ≤ hari ini (bulan sudah selesai); periode sebelumnya sudah `closed`.
- [ ] Simpan file (pola `UploadSignedBastService`), `customer_signer_name`/`position` opsional, `closed_by`, `closed_at`, status `closed`.
- [ ] LKH yang masih `draft`/`submitted` di periode itu tidak lagi bisa diubah (dijaga guard "periode belum ditutup" di §4).
- [ ] Hitung ulang progres project = periode `closed` ÷ `period_count` (bulat ke bawah) lewat `RecalculateProjectProgressService` cabang Support Service.
- [ ] Bila semua periode ditutup: kontrak → `ended`; `CompleteProjectService` menyelesaikan project (aturan lunas SO tetap seperti sekarang).
- [ ] [Q5] Periode yang seluruhnya ditangguhkan tetap memakai alur yang sama (laporan kosong ditandatangani).

## 6. Project issue (tunggakan dan hold)

- [ ] `OpenProjectIssueService`: simpan `raised_by_role` = role pertama user pembuat (Finance, Teknis, ...). Untuk project Support Service, hanya Finance, Teknis, dan Super Admin yang boleh membuat issue.
- [ ] `ResolveProjectIssueService`: untuk project Support Service, tolak bila role user ≠ `raised_by_role` dan bukan Super Admin (`'Kendala ini hanya dapat diselesaikan oleh {role}.'`). [Q6] Tipe lain tidak berubah.
- [ ] Saat project Terkendala: LKH tidak bisa dibuat/disimpan/dikirim/diverifikasi (§4); aktivasi periode dan penagihan tetap jalan (§3); tutup periode tetap boleh.

## 7. Project tanpa tahap

- [ ] `CreateProjectFromSalesOrderService`: project Support Service dibuat tanpa tahap; email project dibuat menambahkan "Langkah berikutnya: buat kontrak layanan."
- [ ] `RecalculateProjectProgressService`: cabang Support Service memakai periode (§5).
- [ ] Halaman project Support Service menyembunyikan tab Tahap, Planning, Kurva S; menampilkan tab Kontrak dan Periode (task 04).

## 8. Pengingat perpanjangan

### `SendRenewalRemindersService::execute(?CarbonInterface $today = null): int`

- [ ] Kontrak `active`, `renewal_reminder_date` ≤ hari ini, `renewal_reminded_at` kosong → kirim `ServiceContractRenewalNotification` ke semua user role Marketing (email employee valid, pola `NotifyTermReadyToBillService`, plus notifikasi database Filament), lalu isi `renewal_reminded_at`.
- [ ] Gagal kirim ke satu penerima tidak menggagalkan yang lain (`report()`).
