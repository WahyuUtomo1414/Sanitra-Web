# Implementation Checklist — Invoice

> **Arsip, bukan acuan.** Digantikan [invoice-pembayaran.md](../../modul/invoice-pembayaran.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Scope:** Entitas Invoice (`trans_sales_invoice_hd`, `trans_sales_invoice_dt`) termasuk pembuatan dari termin Ready to Bill, Void, PDF, dan tampilan Finance. Pembayaran dilacak terpisah di [payment.md](payment.md).

**Acuan:** [bisnis-flow/invoice.md](../bisnis-flow/invoice.md), [filament-resource.md](../filament-resource.md), [filament-lifecycle-hook.md](../filament-lifecycle-hook.md), [database.md](../database.md) §4.21–4.22

> **Reminder:** Tiap selesai item, update `docs/work/YYYY-MM-DD.md`.

## 1. Schema & Model

- [x] Migration `trans_sales_invoice_hd` (Ran) — FK `order_hd_id` wajib, `project_hd_id` nullable, `quotation_hd_id`, `bank_account_id` wajib
- [x] Migration `trans_sales_invoice_dt` (Ran) — FK `sales_term_id`
- [x] Model `TransSalesInvoiceHd` dengan relasi `order`, `project`, `quotation`, `client`, `company`, `bankAccount`, `status`, `items`, `payments`; cast `vat_type` (`VatType`), nominal `decimal:6`, tanggal `date`
- [x] Model `TransSalesInvoiceDt` dengan relasi `invoice`, `salesTerm`
- [x] Factory `TransSalesInvoiceHdFactory`, `TransSalesInvoiceDtFactory`
- [x] Trait `AuditedBySoftDelete` + `SoftDeletes`
- [x] Enum case `AutoCodePrefix::TransSalesInvoiceHd = 'INV'`
- [x] Enum `InvoiceStatus` (`unpaid`, `paid`, `void`) + 3 row aktif di `ms_status` tipe `invoice` (status `partial` dihapus)
- [x] Accessor `isOverdue()` dan `remainingAmount()` di `TransSalesInvoiceHd`

## 2. Service

### 2.1 `app/Services/Invoice/CreateInvoiceFromTermsService`

Semua dalam satu `DB::transaction` (NFR-04).

- [x] Guard semua termin yang dipilih milik `order_hd_id` yang sama
- [x] Guard semua termin status `ready_to_bill`; lock baris dengan `lockForUpdate()`
- [x] Guard termin bebas invoice aktif (cek `trans_sales_invoice_dt` yang join ke invoice status ≠ `void`)
- [x] Guard SO masih `open` (18 November 2026)
- [x] Buat HD invoice; generate `code` via `GenerateCodeService::next(AutoCodePrefix::TransSalesInvoiceHd)`; `grand_total = Σ amount` termin, `vat_amount` dialokasikan dari SO tanpa PPN ganda, `subtotal` mengikuti `vat_type`; selisih pembulatan dibebankan pada invoice terakhir; `project_hd_id` nullable di skema (sisa model DP), dalam alur sekarang termin hanya Siap Ditagih setelah project ada
- [x] Buat baris DT per termin dengan snapshot `percentage`, `amount`
- [x] Update status termin → `invoiced`
- [x] Jika invoice memiliki `project_hd_id`: set `editable = false` pada `trans_project_dt` yang status `completed` (BR-05)
- [ ] (Opsional) tulis log ke `trans_project_monitoring` per tahap yang terkunci (BR-10)
- [ ] Setelah commit: kirim `InvoiceCreatedNotification` (opsional). Pembuatan invoice tidak mengubah status SO.

### 2.2 `app/Services/Invoice/VoidInvoiceService`

- [x] Guard: invoice `unpaid` dan tidak ada payment Pending/Confirmed; payment Pending harus ditolak sebelum Void
- [x] Update invoice `status = void`
- [x] Kembalikan status termin yang terkait → `ready_to_bill` (BR-09)
- [x] Bila project tidak punya invoice aktif lain, semua tahap project dibuka lagi (`editable = true`)
- [ ] Append log ke `trans_project_monitoring` per tahap yang berubah (BR-10)

> Void berlaku untuk semua invoice Belum Dibayar, bukan hanya invoice DP. Pembatasan "hanya invoice DP" dari fase awal sudah tidak ada di kode.

## 3. Filament Resource `TransSalesInvoiceHdResource`

Group: **Keuangan**.

- [x] Properti: `$navigationLabel = 'Invoice'`, `$slug = 'invoices'`, icon currency
- [x] Page: List, View, Edit terbatas (edit disabled begitu ada payment, termasuk Pending/Rejected; BR-11); akses URL edit setelah ada payment redirect ke View dengan notifikasi warning (bukan 403 mentah)
- [x] Table: `code`, `transaction_date`, `due_date` (highlight warna `danger` saat `isOverdue()`), `order.code`, `client.name`, `grand_total`, `status.name` badge; warna dari `InvoiceStatus::from($record->status->code)->color()`, audit
- [x] Filter table: `status_id`, `due_date` range, `client_id`, `company_id`
- [x] Infolist: Informasi Utama + Nominal + Audit; termin yang ditagih tampil di `ItemsRelationManager`
- [x] Export Excel

### 3.1 Custom Page — Create Invoice dari Termin Ready to Bill

- [x] Entry: `BuatInvoiceAction` di `TransSalesOrderHdResource` view page (lihat [sales-order-term.md](sales-order-term.md) §3.2)
- [x] Page menampilkan daftar termin `ready_to_bill` untuk SO terpilih
- [x] Checkbox pemilihan termin + preview `subtotal` / `vat` / `grand_total`
- [x] Field: `transaction_date`, `due_date`, `bank_account_id`, `notes`
- [x] DatePicker `transaction_date` dan `due_date` menggunakan `native(false)`; `transaction_date` dibatasi `minDate` = `transaction_date` SO
- [x] Dropdown `bank_account_id` menampilkan format `Nama Rekening · Nama Bank`
- [x] Submit → panggil `CreateInvoiceFromTermsService`
- [x] Redirect ke view page invoice yang baru dibuat

### 3.2 Relation Manager

- [x] `ItemsRelationManager` → `trans_sales_invoice_dt` (read-only, snapshot termin)
- [x] `PaymentsRelationManager` → `trans_sales_payment` (lihat [payment.md](payment.md); create + Confirm/Reject action); hanya muncul di halaman View, tidak di Edit (`getRelationManagers()` di-override di `EditTransSalesInvoiceHd`)

### 3.3 Custom Action

- [x] `VoidAction` — visible saat status `unpaid` dan tidak ada payment Pending/Confirmed; wajib isi alasan ke `notes`
- [x] `PrintPdfAction` — selalu visible, stream PDF

## 4. PDF Invoice

- [x] `barryvdh/laravel-dompdf` sudah terpasang dan dipakai bersama Quotation
- [x] Template `resources/views/pdf/invoice.blade.php` memakai layout bersama sejak 15 November 2026. Susunan, aturan angka (Mohon Bayar, Sisa Tagihan, DPP per baris), dan partial-nya ada di [printout-pdf.md](printout-pdf.md). Desain "corporate navy" lama sudah tidak dipakai.
- [x] Trigger via action `Download PDF` pada halaman View Invoice; data disiapkan `InvoicePdfDataService`, lalu `Pdf::loadView('pdf.invoice', ...)->setPaper('a4', 'portrait')` dikirim sebagai file unduhan

## 5. Notification

- [ ] (Opsional) `InvoiceCreatedNotification` — ke Finance sebagai log
- [ ] (Scheduler, opsional) `InvoiceOverdueReminder` — reminder H-3 jatuh tempo via Laravel Scheduler (shared hosting cron, bukan queue worker)

## 6. Test

Test PHPUnit dihapus 15 November 2026. Pembuatan invoice, kunci tahap, dan void invoice dicakup E2E `flows/konsultan-project.spec.ts` (belum dijalankan). Belum dicakup: edit invoice ditolak setelah ada payment (BR-11), role negatif (Marketing/Teknis membuka `/dashboard/invoices`), dan dua invoice aktif lalu batalkan salah satu.

Resource Invoice menyediakan List/View, edit data administratif sebelum ada payment, Void, item dan payment relation manager, filter, export, serta unduh PDF. Notifikasi invoice dan log monitoring saat void masih ditunda.
