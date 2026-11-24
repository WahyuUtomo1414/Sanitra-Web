# Task 02 — Model, Migration, Enum, Seeder

**Tujuan:** membuat skema Support Service sesuai [01-tabel.md](01-tabel.md).

> Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.

**Pola:** master memakai `MasterTableColumns`, transaksi memakai `TransactionTableColumns` (contoh `create_trans_project_issue_table`, `create_ms_term_table`). Model memakai `AuditedBySoftDelete`, `SoftDeletes`; master juga `LogsMasterActivity`.

## 1. Enum

- [ ] `App\Enums\ServiceChecklistSection` (string): `A`, `B`, `C`, `D` dengan `label()` (Pemeliharaan Bak, Pemeliharaan Peralatan, Analisa Lab (Outlet IPAL), Lain-lain).
- [ ] `App\Enums\ServiceType`: `Full = 'full'`, `Half = 'half'`, `label()` (Full Service, Half Service).
- [ ] `App\Enums\ServiceCondition`: `N`, `K`, `R` (Normal, Kurang, Rusak).
- [ ] `App\Enums\ServiceWorkStatus`: `S`, `B` (Sudah dikerjakan, Belum dikerjakan).
- [ ] `StatusType`: `ServiceContract = 'service_contract'`, `ServicePeriod = 'service_period'`, `ServiceDaily = 'service_daily'`.
- [ ] `App\Enums\Status\ServiceContractStatus` (`active`, `ended`, `extended`), `ServicePeriodStatus` (`scheduled`, `running`, `closed`), `ServiceDailyStatus` (`draft`, `submitted`, `verified`, `rejected`) mengikuti pola `ProjectIssueStatus` (method `type()`, `color()`).
- [ ] `AutoCodePrefix::TransServiceContract = 'SVC'` (format transaksi).

## 2. Migration tabel baru

Urutan timestamp mengikuti dependensi.

- [ ] `create_ms_service_checklist_table`: `ms_service_checklist_hd` + `ms_service_checklist_dt` (01-tabel §2).
- [ ] `create_trans_service_contract_table`: `trans_service_contract` + `trans_service_contract_operator` (01-tabel §3).
- [ ] `create_trans_service_period_table` (01-tabel §4.1).
- [ ] `create_trans_service_daily_table`: `trans_service_daily_hd` + `trans_service_daily_dt` (01-tabel §5).

## 3. Migration tabel yang sudah ada

- [ ] `add_raised_by_role_to_trans_project_issue_table`: `raised_by_role` `string(32)`, nullable, setelah `description`.
- [ ] [Q1] `change_percentage_to_decimal_on_trans_sales_term_table`: `percentage` → `decimal(5,2)`; juga `ms_term_dt.percentage`. Data lama tetap (bilangan bulat valid sebagai desimal).

## 4. Model

| Model | Tabel | Relasi | Cast / helper |
| --- | --- | --- | --- |
| `MsServiceChecklistHd` | `ms_service_checklist_hd` | `details()` HasMany urut `sequence` | `section` → enum, `is_single_row` bool, scope `active` |
| `MsServiceChecklistDt` | `ms_service_checklist_dt` | `group()` BelongsTo | |
| `TransServiceContract` | `trans_service_contract` | `project()`, `operators()`, `periods()`, `supervisor()`, `status()` | `service_type` enum, `service_days` array, tanggal; helper `isServiceDay(CarbonInterface)`, `primaryOperator()`, `currentPeriod()` |
| `TransServiceContractOperator` | `trans_service_contract_operator` | `contract()`, `employee()` | helper `isAssignedOn(CarbonInterface)` |
| `TransServicePeriod` | `trans_service_period` | `contract()`, `term()` (`TransSalesTerm`), `dailyReports()`, `closedBy()`, `status()` | helper `isPaid()` (invoice termin lunas), `label()` ("Januari 2027") |
| `TransServiceDailyHd` | `trans_service_daily_hd` | `contract()`, `period()`, `operator()`, `details()`, `documents()` (`ms_document`, `ref_type = service_daily`), `verifiedBy()`, `status()` | |
| `TransServiceDailyDt` | `trans_service_daily_dt` | `header()`, `checklistItem()` | `condition`, `work_status` enum |

- [ ] Relasi balik: `TransProjectHd::serviceContract()` HasOne; `TransSalesTerm::servicePeriod()` HasOne; `TransProjectHd::isSupportService(): bool` (lewat `projectType->category`).
- [ ] `TransProjectIssue`: kolom `raised_by_role` di `$fillable`/`$guarded` sesuai pola model.

## 5. Seeder

- [ ] `StatusSeeder`: status tipe `service_contract`, `service_period`, `service_daily` (nama Indonesia: Aktif, Berakhir, Diperpanjang; Terjadwal, Berjalan, Ditutup; Draft, Dikirim, Diverifikasi, Ditolak).
- [ ] `ServiceChecklistSeeder`: 9 grup dan 25 pekerjaan dari 01-tabel §2.3. Idempoten berdasarkan `(section, group_name)` dan `(checklist_hd_id, task_name)`. Dipanggil `SanitraMasterSeeder`.
- [ ] `ProjectSeeder`: tipe Support Service dengan `category = support_service` bila belum ada.
- [ ] `TermSeeder`: [Q1] tambah template "Support Service 12 bulan" (kategori Support Service, 12 termin bulanan, threshold 0) bila persentase desimal disetujui; atur ulang `ProjectCategory` filter di form Template Termin agar Support Service bisa dipilih.

## 6. Dokumentasi

- [ ] `docs/database.md`: tambah tabel Support Service dan kolom baru.
- [ ] Centang item di file ini dan catat di `docs/work/YYYY-MM-DD.md`.
