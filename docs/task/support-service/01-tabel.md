# Support Service — Rancangan Tabel

Rancangan 24 November 2026. Keputusan dan pertanyaan terbuka ada di [README.md](README.md).

Konvensi:
- Tabel master memakai trait `MasterTableColumns` (`active`, `created_by`, `updated_by`, `deleted_by`, timestamps, soft delete).
- Tabel transaksi memakai trait `TransactionTableColumns` (`status_id` → `ms_status`, kolom audit, soft delete). Tabel detail memakai `addAuditColumns($table, withStatus: false)`.
- Status disimpan di `ms_status` dengan tipe baru di `StatusType`.

## 1. Gambaran relasi

```text
ms_service_checklist_hd ──< ms_service_checklist_dt                (master daftar pekerjaan)

trans_project_hd ── 1:1 ── trans_service_contract
                              ├──< trans_service_contract_operator ──> ms_employee
                              ├──< trans_service_period ── 1:1 ──> trans_sales_term
                              │        └──< trans_service_daily_hd   (LKH, satu per tanggal)
                              │                 ├──< trans_service_daily_dt ──> ms_service_checklist_dt (nullable)
                              │                 └──< ms_document (ref_type = service_daily)
                              └── (Laporan Pemeliharaan = tarikan dari daily_dt per periode, tanpa tabel)
```

| SRS (ERD §3) | Rancangan ini |
| --- | --- |
| `ms_service_task` | `ms_service_checklist_hd` + `ms_service_checklist_dt` |
| `trans_service_contract` | sama |
| `trans_service_contract_operator` | sama |
| `trans_service_period` | sama |
| `trans_service_daily_report` + `_dt` | `trans_service_daily_hd` + `trans_service_daily_dt` |
| `trans_service_attachment` | tidak dibuat; `ms_document` |

## 2. Master daftar pekerjaan

### 2.1 `ms_service_checklist_hd` (grup)

| Kolom | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint PK | ✓ | |
| `section` | `string(1)` | ✓ | Enum `ServiceChecklistSection`: `A` Pemeliharaan Bak, `B` Pemeliharaan Peralatan, `C` Analisa Lab (Outlet IPAL), `D` Lain-lain |
| `group_name` | `string(128)` | ✓ | Contoh: Bak Influent, Blower, Pompa |
| `sequence` | `unsignedSmallInteger` | ✓ | Urutan grup dalam bagian (nomor 1, 2, 3 di Excel) |
| `is_single_row` | boolean, default false | ✓ | Grup dicetak sebagai satu baris yang diisi langsung (contoh: C Analisa Lab). Grup seperti ini punya tepat satu pekerjaan |
| `notes` | text, nullable | – | |
| kolom master | `MasterTableColumns` | | `active` = grup tampil di LKH baru |

Index `(section, sequence)`.

### 2.2 `ms_service_checklist_dt` (pekerjaan)

| Kolom | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint PK | ✓ | |
| `checklist_hd_id` | FK → `ms_service_checklist_hd`, cascade | ✓ | |
| `task_name` | `string(255)` | ✓ | Contoh: Pembersihan Grease Trap |
| `sequence` | `unsignedSmallInteger` | ✓ | Urutan dalam grup (a, b, c di Excel) |
| `notes` | text, nullable | – | Petunjuk pengisian, misalnya "isi nilai pH di Keterangan" |
| kolom master | `MasterTableColumns` | | `active` = pekerjaan tampil di LKH baru |

Index `(checklist_hd_id, sequence)`.

Bagian D Lain-lain tidak punya master: operator mengetik pekerjaan tambahan langsung di LKH.

### 2.3 Data awal (`ServiceChecklistSeeder`, dari Excel Lembar Kerja Harian)

| Bagian | No | Grup | Pekerjaan |
| --- | --- | --- | --- |
| A | 1 | Bak Influent | a. Pembersihan Grease Trap; b. Pembersihan Screen |
| A | 2 | Bak Equalisasi | a. Pemeriksaan Kerataan Pengadukan; b. Pembersihan dari kotoran/sampah |
| A | 3 | Bak Aerasi | a. Pemeriksaan diffuser dan kerataan aerasi; b. Pemeriksaan pH; c. Pemeriksaan warna air |
| A | 4 | Bak Sedimentasi | a. Pembersihan dari kotoran/sampah; b. Pemeriksaan air lift (sirkulasi lumpur) |
| A | 5 | Bak Effluent | a. Pemeriksaan pH; b. Pemeriksaan Debit; c. Pengecekan Chemical |
| B | 1 | Blower | a. Pemeriksaan level oli; b. Pemeriksaan grease; c. Pemeriksaan kekencangan V-Belt; d. Pemeriksaan pulley & baut; e. Pembersihan slincer & filter; f. Pemeriksaan kondisi motor |
| B | 2 | Pompa | a. Pemeriksaan automatic WLC; b. Pemeriksaan impeler; c. Pembersihan pompa |
| B | 3 | Panel | a. Pemeriksaan kondisi panel; b. Pemeriksaan circuit, wiring & relay; c. Pengecekan amper & voltage |
| C | 1 | Analisa Lab (Outlet IPAL) (`is_single_row`) | Analisa Lab (Outlet IPAL) |

Total 9 grup, 25 pekerjaan.

## 3. Kontrak layanan

### 3.1 `trans_service_contract`

| Kolom | Tipe | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint PK | ✓ | ✓ | |
| `code` | `string(50)`, unique | ✓ | ✓ | `AutoCodePrefix::TransServiceContract` = `SVC` (SVC/yy/mm/nnnn) |
| `transaction_date` | date | ✓ | ✓ | Tanggal kontrak; boleh tanggal berapa pun (misalnya ditandatangani 15 Januari). Bawaan hari ini, dapat diubah |
| `project_hd_id` | FK → `trans_project_hd`, unique | ✓ | | Satu project = satu kontrak. Hanya project dengan alur kerja `support_service` |
| `location` | `string(255)` | ✓ | | Lokasi IPAL; tercetak di LKH dan laporan |
| `service_type` | `string(16)` | ✓ | | Enum `ServiceType`: `full` (setiap hari), `half` (3 hari per minggu) |
| `service_days` | json, nullable | Half | | Hari layanan ISO 1–7, contoh `[1,3,5]` (Senin, Rabu, Jumat). Wajib tepat 3 hari bila `half`; kosong bila `full` |
| `start_date` | date | ✓ | | Mulai pelaksanaan; wajib tanggal 1 dan tidak sebelum bulan `transaction_date` |
| `end_date` | date | ✓ | | Akhir pelaksanaan; wajib tanggal terakhir bulan. Masa kontrak **minimal 12 bulan** (boleh lebih, kelipatan bulan) |
| `period_count` | `unsignedSmallInteger` | ✓ | ✓ | Jumlah bulan kalender dalam masa kontrak, minimal 12. Harus sama dengan jumlah termin di SO |
| `supervisor_employee_id` | FK → `ms_employee`, nullable | – | | Tercetak di "Diperiksa oleh" (pertanyaan terbuka no. 5) |
| `renewal_reminder_date` | date | ✓ | ✓ | Otomatis 3 bulan sebelum `end_date` (contoh: kontrak berakhir 31 Desember 2027 → pengingat 30 September 2027). Tidak diisi manual |
| `renewal_reminded_at` | datetime, nullable | – | ✓ | Diisi saat pengingat terkirim, agar tidak terkirim dua kali. Pengingat dikirim job terjadwal harian ke semua user role Marketing (email + notifikasi di panel) |
| `notes` | text, nullable | – | | |
| kolom transaksi | `TransactionTableColumns` | ✓ | | Status tipe `service_contract`: `active` Aktif, `ended` Berakhir, `extended` Diperpanjang |

Index `(status_id, transaction_date)`.

### 3.2 `trans_service_contract_operator`

| Kolom | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint PK | ✓ | |
| `contract_id` | FK → `trans_service_contract` | ✓ | |
| `employee_id` | FK → `ms_employee` | ✓ | Operator; perlu akun user (`users.employee_id`) untuk mengisi LKH |
| `is_primary` | boolean, default false | ✓ | Operator utama; tercetak di "Disiapkan oleh". Satu operator utama aktif per kontrak (dijaga service) |
| `start_date` | date | ✓ | Mulai penugasan |
| `end_date` | date, nullable | – | Akhir penugasan; kosong = masih bertugas |
| `notes` | text, nullable | – | |
| kolom audit tanpa status | | | |

Index `(contract_id, employee_id)`. Operator boleh diganti tanpa mengubah LKH yang sudah ada.

## 4. Periode layanan (header Laporan Pemeliharaan)

### 4.1 `trans_service_period`

| Kolom | Tipe | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint PK | ✓ | ✓ | |
| `contract_id` | FK → `trans_service_contract` | ✓ | ✓ | |
| `period_no` | `unsignedSmallInteger` | ✓ | ✓ | 1 sampai `period_count` |
| `start_date` | date | ✓ | ✓ | Tanggal 1 bulan ke-`period_no` sejak `contract.start_date` |
| `end_date` | date | ✓ | ✓ | Tanggal terakhir bulan yang sama (28, 29, 30, atau 31) |
| `sales_term_id` | FK → `trans_sales_term`, unique | ✓ | ✓ | Termin bulanan urutan ke-`period_no` di SO |
| `signed_file_path` | string, nullable | Saat ditutup (lihat pertanyaan terbuka no. 5 untuk periode yang ditangguhkan) | | Scan/foto Laporan Pemeliharaan yang sudah ditandatangani Operator, Supervisor, dan pelanggan. Bukti dasar penagihan periode; pola sama dengan `trans_bast`. Tidak mengubah SO |
| `customer_signer_name` | `string(128)`, nullable | – | | Nama pelanggan di "Mengetahui"; boleh kosong (ditulis tangan) |
| `customer_signer_position` | `string(128)`, nullable | – | | Jabatan pelanggan |
| `closed_by` | FK → `users`, nullable | – | ✓ | |
| `closed_at` | datetime, nullable | – | ✓ | |
| `notes` | text, nullable | – | | |
| kolom transaksi | `TransactionTableColumns` | ✓ | | Status tipe `service_period`: `scheduled` Terjadwal, `running` Berjalan, `closed` Ditutup. Status bayar tidak disimpan di sini; dibaca dari invoice termin (`sales_term_id`) |

Unique `(contract_id, period_no)`.

### 4.2 Laporan Pemeliharaan (tanpa tabel)

Disusun saat dicetak:

- **Baris**: pekerjaan yang muncul di `trans_service_daily_dt` milik LKH berstatus Diverifikasi dalam periode itu, urut `section` → `group_sequence` → `sequence`. Pekerjaan master dikelompokkan per `checklist_dt_id`; baris Lain-lain (bagian D) per `task_name`.
- **Kolom**: setiap tanggal dalam bulan periode (28–31 kolom).
- **Sel ✓**: `work_status = S` pada tanggal tersebut. Tanggal yang bukan hari layanan (Half Service) diarsir.
- **Kepala**: lokasi (kontrak), bulan periode (contoh: "Pelaksanaan (Bulan Januari 2027)").
- **Tanda tangan**: Disiapkan oleh (operator utama, Operator IPAL), Diperiksa oleh (Supervisor), Mengetahui (pelanggan dan jabatan).

Setelah periode ditutup, LKH di periode itu terkunci sehingga hasil cetak tidak berubah.

### 4.3 Siklus periode

| Kapan | Yang terjadi |
| --- | --- |
| Kontrak dibuat | Semua periode dibuat berstatus Terjadwal, dipasangkan berurutan dengan termin bulanan SO |
| Tanggal 1 bulan periode (job harian) | Periode → Berjalan; termin periode → Siap Ditagih (notifikasi Finance seperti biasa). Tetap terjadi walau project Terkendala |
| Selama Berjalan | LKH diisi, kecuali project Terkendala (layanan ditangguhkan). Badge "Belum Dibayar" bila invoice termin belum lunas |
| Akhir bulan | Laporan Pemeliharaan dicetak, ditandatangani, diunggah; Teknis menutup periode → Ditutup; progres project dihitung ulang |

## 5. Lembar Kerja Harian

### 5.1 `trans_service_daily_hd`

| Kolom | Tipe | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint PK | ✓ | ✓ | |
| `contract_id` | FK → `trans_service_contract` | ✓ | ✓ | |
| `period_id` | FK → `trans_service_period` | ✓ | ✓ | Periode yang mencakup `report_date` |
| `report_date` | date | ✓ | | Bawaan hari ini; harus hari layanan kontrak. Unique `(contract_id, report_date)` |
| `operator_employee_id` | FK → `ms_employee` | ✓ | ✓ | "Dikerjakan oleh"; harus operator kontrak yang bertugas pada tanggal itu |
| `notes` | text, nullable | – | | Catatan umum hari itu |
| `submitted_at` | datetime, nullable | – | ✓ | |
| `verified_by` | FK → `users`, nullable | – | ✓ | "Diperiksa oleh" (Supervisor) |
| `verified_at` | datetime, nullable | – | ✓ | |
| `rejected_reason` | text, nullable | Saat ditolak | | Alasan penolakan terakhir |
| kolom transaksi | `TransactionTableColumns` | ✓ | | Status tipe `service_daily`: `draft` Draft, `submitted` Dikirim, `verified` Diverifikasi, `rejected` Ditolak |

Index `(period_id, status_id)`. Lampiran foto atau hasil lab: `ms_document` dengan `ref_type = service_daily`, `ref_id = trans_service_daily_hd.id`.

### 5.2 `trans_service_daily_dt`

| Kolom | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint PK | ✓ | |
| `daily_hd_id` | FK → `trans_service_daily_hd`, cascade | ✓ | |
| `checklist_dt_id` | FK → `ms_service_checklist_dt`, nullable | – | Kosong untuk baris Lain-lain (bagian D) |
| `section` | `string(1)` | ✓ | Salinan dari master; `D` untuk Lain-lain |
| `group_name` | `string(128)`, nullable | – | Salinan; kosong untuk Lain-lain |
| `group_sequence` | `unsignedSmallInteger` | ✓ | Salinan urutan grup |
| `is_single_row` | boolean, default false | ✓ | Salinan dari grup |
| `task_name` | `string(255)` | ✓ | Salinan, atau diketik operator untuk Lain-lain |
| `sequence` | `unsignedSmallInteger` | ✓ | Urutan dalam grup |
| `condition` | `string(1)`, nullable | Saat dikirim | Enum `ServiceCondition`: `N` Normal, `K` Kurang, `R` Rusak |
| `work_status` | `string(1)`, nullable | Saat dikirim | Enum `ServiceWorkStatus`: `S` Sudah dikerjakan, `B` Belum dikerjakan |
| `remarks` | text, nullable | Bila K atau R | Keterangan, termasuk hasil ukur (nilai pH, debit, hasil lab) |
| kolom audit tanpa status | | | |

Index `(daily_hd_id, section, group_sequence, sequence)`. Unique `(daily_hd_id, checklist_dt_id)` (baris Lain-lain dengan `checklist_dt_id` kosong boleh lebih dari satu).

Saat LKH dibuat, DT terisi otomatis dari semua grup dan pekerjaan master yang aktif. LKH hanya bisa dikirim bila semua baris sudah berisi kondisi dan status.

## 6. Perubahan tabel yang sudah ada

| Tabel | Perubahan | Catatan |
| --- | --- | --- |
| `ms_status` (seeder) | Tipe `service_contract`, `service_period`, `service_daily` | `StatusType` + enum `App\Enums\Status\*` |
| `AutoCodePrefix` | `TransServiceContract = 'SVC'` | |
| `trans_sales_term` | Kemungkinan `percentage` → desimal | Pertanyaan terbuka no. 2 |
| `trans_project_hd` | Tidak ada kolom baru | `progress_percentage` diisi = periode ditutup ÷ `period_count` |
| `ms_document` | Tidak berubah | `ref_type` baru `service_daily` |
| `trans_project_issue` | Tambah `raised_by_role` `string(32)`, nullable | Role pembuat issue saat dibuat (`Finance`, `Teknis`, ...). Untuk Support Service, hanya role ini (dan Super Admin) yang boleh menyelesaikan issue. Kosong untuk issue lama |
| `RoleSeeder` | Finance mendapat `CreateIssue:TransProjectHd` dan `ResolveIssue:TransProjectHd` | Teknis mendapat `ResolveIssue:TransProjectHd`; pembatasan "hanya role pembuat" dijaga service |

## 7. Aturan yang dijaga service (bukan constraint database)

- Kontrak hanya untuk project beralur kerja `support_service`; masa kontrak minimal 12 bulan; `period_count` sama dengan jumlah termin SO.
- Pengingat perpanjangan: job harian mengirim email dan notifikasi panel ke role Marketing untuk kontrak Aktif yang `renewal_reminder_date` ≤ hari ini dan `renewal_reminded_at` masih kosong.
- Satu operator utama aktif per kontrak.
- LKH: tanggal harus hari layanan dan di dalam masa kontrak; operator harus bertugas pada tanggal itu; periode yang sudah ditutup tidak bisa ditambah atau diubah LKH-nya.
- Aktivasi periode (tanggal 1): periode → Berjalan, termin → Siap Ditagih, termasuk saat project Terkendala.
- Tutup periode: wajib `signed_file_path`; progres project dihitung ulang. Tidak mengubah status termin (sudah ditagih di awal).
- Project Terkendala (ada issue terbuka): LKH tidak bisa dibuat, dikirim, atau diverifikasi. Bulan yang ditangguhkan hangus; masa kontrak tidak diperpanjang.
- Project issue Support Service: dibuat oleh Finance atau Teknis; diselesaikan hanya oleh role yang sama dengan `raised_by_role` (atau Super Admin).
