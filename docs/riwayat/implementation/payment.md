# Implementation Checklist — Payment

> **Arsip, bukan acuan.** Digantikan [invoice-pembayaran.md](../../modul/invoice-pembayaran.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Scope:** Entitas Payment (`trans_sales_payment`) — pencatatan pembayaran penuh, konfirmasi/penolakan, dan pembaruan status invoice, termin, project, dan SO.

> **Pembaruan 15 November 2026:** DP wajib dihapus. Konfirmasi pembayaran tidak lagi membuka Sales Order (`draft` → `open`), karena SO sudah Berjalan sejak quotation disetujui dan project bisa dibuat tanpa menunggu pembayaran. Setelah termin Lunas, `ConfirmPaymentService` memanggil `CompleteProjectService` untuk menutup project dan SO bila progress 100% dan semua termin Lunas.

**Acuan:** [bisnis-flow/payment.md](../bisnis-flow/payment.md), [filament-resource.md](../filament-resource.md), [filament-lifecycle-hook.md](../filament-lifecycle-hook.md), [database.md](../database.md) §4.23

> **Reminder:** Tiap selesai item, update `docs/work/YYYY-MM-DD.md`.

## 1. Schema & Model

- [x] Migration `trans_sales_payment` (Ran) — FK `invoice_hd_id`, `payment_method` string, `payment_proof` nullable, `reference_no` nullable
- [x] Model `TransSalesPayment` dengan relasi `invoice`, `status`; cast `payment_method` (`PaymentMethod`), `amount` `decimal:6`, `transaction_date` `date`
- [x] Factory `TransSalesPaymentFactory`
- [x] Trait `AuditedBySoftDelete` + `SoftDeletes`
- [x] Enum case `AutoCodePrefix::TransSalesPayment = 'PAY'`
- [x] Enum `PaymentMethod` (`cash`, `transfer`, `giro`) + helper `label()`
- [x] Enum `PaymentStatus` (`pending`, `confirmed`, `rejected`) + 3 row aktif di `ms_status` tipe `payment`

## 2. Service

### 2.1 `app/Services/Payment/RecordPaymentService`

- [x] Guard invoice status = `unpaid`
- [x] Guard `amount = grand_total` invoice dan tidak ada payment Pending/Confirmed lain untuk invoice yang sama
- [x] Generate `code` via `GenerateCodeService::next(AutoCodePrefix::TransSalesPayment)`
- [x] Simpan payment default status `pending`
- [x] `FileUpload` menyimpan bukti ke disk `public` di folder `payments/proof`; service memvalidasi path file sebelum menyimpan payment

### 2.2 `app/Services/Payment/ConfirmPaymentService`

Semua dalam satu `DB::transaction` (NFR-04).

- [x] Guard payment status = `pending`, invoice masih `unpaid`, dan belum ada payment Confirmed lain
- [x] Update payment status → `confirmed`
- [x] Validasi ulang `amount = grand_total`; invoice → `paid` setelah payment penuh Confirmed
- [x] Jika invoice `paid`: semua termin yang terkait → `paid`
- [x] ~~Transisi SO `draft` → `open` setelah termin DP lunas~~ — dihapus 15 November 2026 bersama DP wajib
- [x] Penutupan otomatis: bila invoice punya project, panggil `CompleteProjectService` (project 100% dan semua termin Lunas → project Selesai, SO `closed` dengan alasan `completed`)
- [x] Email pembuatan project dikirim dari `CreateProjectFromSalesOrderService` (bukan dari alur pembayaran)

### 2.3 `app/Services/Payment/RejectPaymentService`

- [x] Guard payment status = `pending`
- [x] Update payment status → `rejected`
- [x] Tidak mengubah invoice/SO (payment Rejected tidak dihitung)

## 3. Filament Resource `TransSalesPaymentResource`

Group: **Keuangan**.

- [x] Properti: `$navigationLabel = 'Pembayaran'`, `$slug = 'payments'`
- [x] Form (`TransSalesPaymentForm`): `invoice_hd_id` (searchable, live); `transaction_date` DatePicker `native(false)` dengan `minDate` = `transaction_date` SO (via `Get` pada form standalone, via parameter `?string $minDate` saat dipanggil dari `PaymentsRelationManager`); `amount` read-only + format Rupiah (`Rp 12.210.000`) — diformat di `afterStateHydrated` dan `afterStateUpdated` invoice select, di-strip titik via `dehydrateStateUsing` sebelum dikirim ke service; `payment_method` (select enum `PaymentMethod`); `reference_no` (muncul kalau `payment_method` butuh); `payment_proof` (upload disk `public`); `notes`
- [x] Field `code` `disabled()->dehydrated(false)`; nomor dibuat oleh `RecordPaymentService` melalui `handleRecordCreation`
- [x] Table: `code`, `transaction_date`, `invoice.code`, `amount`, `payment_method`, `status.name` badge; warna dari `PaymentStatus::from($record->status->code)->color()`, `reference_no`, audit
- [x] Filter: `status_id`, `payment_method`, tanggal
- [x] Infolist menampilkan gambar bukti atau tautan pembuka PDF + Audit Data
- [x] Export Excel

### 3.1 Custom Action

- [x] `ConfirmAction` — visible saat `pending`; `requiresConfirmation`; panggil `ConfirmPaymentService`
- [x] `Download Kwitansi` — visible saat `confirmed`; data dari `ReceiptPdfDataService`, template `pdf/receipt.blade.php`. Rincian di [printout-pdf.md](printout-pdf.md)
- [x] `RejectAction` — visible saat `pending`; modal wajib isi alasan ke `notes`

### 3.2 Relation Manager di Invoice

Pembuatan payment lebih natural dari halaman invoice. Lacak di [invoice.md](invoice.md) §3.2 — `PaymentsRelationManager` memakai service pada bagian ini.

Policy Shield untuk resource Payment sudah dibuat, dan permission Finance sudah dijalankan lewat `RoleSeeder`.

## 4. Dashboard Finance (FR-41)

Widget `FinanceStatsWidget`, `FinanceRevenueChartWidget`, dan `FinanceInvoiceStatusChartWidget` sudah ada di `app/Filament/Widgets/`. Checklist di bawah adalah rancangan awal dan belum dicocokkan satu per satu dengan isi widget. Filter kode status harus lewat relasi `status` atau FK `status_id`.

- [ ] `FinanceStatsWidget` berisi:
  - [ ] Termin Ready to Bill (`TransSalesTerm::whereRelation('status', 'code', 'ready_to_bill')->count()`)
  - [ ] Invoice Outstanding (`TransSalesInvoiceHd::whereRelation('status', 'code', 'unpaid')->count()`)
  - [ ] Total Outstanding (`Σ grand_total` dari invoice Unpaid)
  - [ ] Overdue (invoice Unpaid dengan `due_date < today()`), warna `danger`
  - [ ] Revenue bulan ini (`Σ amount payment confirmed` di bulan berjalan)
- [ ] `PaymentChartWidget` — bar chart 12 bulan terakhir
- [ ] `InvoiceStatusChartWidget` — doughnut distribusi status invoice
- [ ] Widget visible hanya untuk role **Owner** dan **Finance**

## 5. Notification

- [x] `ProjectCreatedNotification` ke PPIC dan Teknis setelah project dibuat (BR-15); dikirim dari `CreateProjectFromSalesOrderService`
- [ ] (Opsional) `PaymentRejectedNotification` — ke Finance sebagai log penolakan

## 6. Test

Test PHPUnit dihapus 15 November 2026. Catat dan konfirmasi pembayaran sampai penutupan otomatis SO dicakup E2E `flows/konsultan-project.spec.ts` (belum dijalankan). Belum dicakup: Tolak Pembayaran (invoice, termin, SO tidak berubah), pembayaran Pending tidak mengurangi tagihan, dan role negatif.
