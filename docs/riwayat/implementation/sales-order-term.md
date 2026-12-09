# Implementation Checklist — Sales Order & Term

> **Arsip, bukan acuan.** Digantikan [sales-order-termin.md](../../modul/sales-order-termin.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

> **Pembaruan 15 November 2026 (DP wajib dihapus):** Sales Order dibuat langsung berstatus `open` (Berjalan); status `draft` (Menunggu DP) dihapus dari enum dan SO lama dipindahkan lewat migration `move_draft_sales_orders_to_open`. Semua termin disalin berstatus `pending`; termin threshold 0% menjadi `ready_to_bill` saat project dibuat. Project dibuat dari SO `open` tanpa menunggu pembayaran apa pun. Butir di bawah yang menyebut DP atau SO `draft` sudah disesuaikan.

**Scope:** Entitas Sales Order (`trans_sales_order_hd`, `trans_sales_order_dt`) dan Term (`trans_sales_term`), termasuk pembentukan SO otomatis saat Quotation Approved (BR-17) dan transisi status termin (BR-04).

**Acuan:** [bisnis-flow/sales-order-term.md](../bisnis-flow/sales-order-term.md), [filament-resource.md](../filament-resource.md), [filament-lifecycle-hook.md](../filament-lifecycle-hook.md), [database.md](../database.md) §4.15–4.17

> **Reminder:** Tiap selesai item, update `docs/work/YYYY-MM-DD.md`.

## 1. Schema & Model

- [x] Migration `trans_sales_order_hd` (Ran) dengan unique `quotation_hd_id`; kolom `close_reason` + `close_notes` ditambah via migration terpisah; `payment_status_id` sudah dihapus
- [x] Migration `trans_sales_order_dt` (Ran) dengan FK `quotation_dt_id` sebagai pointer ke sumber salinan
- [x] Migration `trans_sales_term` (Ran) — FK `quotation_hd_id` wajib, `order_hd_id` nullable; unique (`quotation_hd_id`, `sequence`)
- [x] Model `TransSalesOrderHd` dengan relasi `quotation`, `items`, `terms`, `project`, `invoices`, `status`, `client`, `projectType`, `company`; cast `vat_type`, `close_reason` (`OrderCloseReason`), nominal `decimal:6`; method `paymentSummary(): string`
- [x] Model `TransSalesOrderDt` dengan relasi `order`, `quotationDetail`, `item`, `unit`
- [x] Model `TransSalesTerm` dengan relasi `quotation`, `order`, `status`, `invoiceDetails`; cast `amount` `decimal:6`
- [x] Factory `TransSalesOrderHdFactory`, `TransSalesOrderDtFactory`, `TransSalesTermFactory`
- [x] Trait `AuditedBySoftDelete` + `SoftDeletes` pada ketiga model
- [x] Enum case `AutoCodePrefix::TransSalesOrderHd = 'SO'`
- [x] Enum `StatusType::Order` (tipe `order_payment` dihapus)
- [x] Enum `OrderStatus` (`open`, `closed`) + 2 row aktif di `ms_status` tipe `order` (`draft` dihapus 15 November 2026)
- [x] Enum `OrderCloseReason` (`completed`, `manual`) — bukan tipe ms_status, disimpan di kolom `close_reason`
- [x] Enum `TermStatus` (`draft`, `pending`, `ready_to_bill`, `invoiced`, `paid`) + 5 row aktif di `ms_status` tipe `term`

## 2. Service

### 2.1 `app/Services/SalesOrder/CreateSalesOrderFromQuotationService`

Dipanggil dari `ApproveQuotationService` dalam satu `DB::transaction` (BR-17).

- [x] Guard: quotation status = `sent`; FK unique → lempar `DomainException` kalau SO sudah ada
- [x] Copy field finansial dari HD quotation → HD SO; generate `code` via `GenerateCodeService::next(AutoCodePrefix::TransSalesOrderHd)`
- [x] Copy semua `trans_sales_quotation_dt` → `trans_sales_order_dt` (dengan `quotation_dt_id` pointer)
- [x] Update `trans_sales_term`: set `order_hd_id` dan pertahankan `amount` yang sudah dihitung serta disimpan selama quotation; semua termin → `pending`
- [x] Set `status_id` SO = `open` (Berjalan)

### 2.2 `app/Services/SalesOrder/CheckTermReadyToBillService`

Dipanggil oleh service project saat progress berubah, dan sekali dengan progress 0 saat project dibuat (`CreateProjectFromSalesOrderService`).

- [x] Loop termin SO status `pending` → kalau `progress_percentage ≥ progress_threshold` dan termin belum berada di invoice aktif, update ke `ready_to_bill`
- [x] Trigger `TermReadyToBillNotification` ke Finance lewat `NotifyTermReadyToBillService` di `DB::afterCommit`

### 2.3 ~~`app/Services/SalesOrder/RecalculateOrderPaymentStatusService`~~ (DIHAPUS)

Service ini sudah dihapus. Status pembayaran SO tidak lagi disimpan sebagai kolom; dihitung via `paymentSummary()` pada model. Penutupan SO otomatis dilakukan `CompleteProjectService` (dipanggil `ConfirmPaymentService`) saat progress 100% dan semua termin Lunas.

### 2.4 `app/Services/SalesOrder/CloseOrderService`

- [x] Guard: SO status `open`
- [x] Guard: tidak ada invoice dengan status `unpaid`
- [x] Jika SO punya project berstatus `on_progress` → project diubah ke `cancelled`
- [x] Set SO `status_id = closed`, `close_reason`, `close_notes`
- [x] Dipanggil dari action **Tutup SO** di `ViewTransSalesOrderHd`

## 3. Filament Resource `TransSalesOrderHdResource`

Group: **Penjualan**. Read-mostly — SO dibuat otomatis, tidak ada `CreateAction`.

- [x] Properti: `$navigationLabel = 'Sales Order'`, `$slug = 'sales-orders'`, icon
- [x] Page: List, View, Edit terbatas (hanya `notes`)
- [x] Table: `code`, `transaction_date`, `quotation.code`, `client.name`, `grand_total`, `status.name` badge (label bergantung `close_reason` saat closed), kolom `Status Bayar` computed via `paymentSummary()`, audit
- [x] Filter table: `status_id`, `client_id`, `company_id` (filter `payment_status_id` dihapus)
- [x] Infolist: Informasi Utama + Nominal + `close_reason`/`close_notes` (visible saat closed) + Audit
- [x] Export Excel

### 3.1 Relation Manager

- [x] `ItemsRelationManager` → `trans_sales_order_dt` (read-only); tombol **Detail** membuka modal infolist (item, unit, qty, harga, diskon, total, catatan)
- [x] `TermsRelationManager` → `trans_sales_term` filter `order_hd_id`; status badge; edit hanya `notes`; tombol **Detail** membuka modal infolist (nama termin, urutan, persentase, threshold, nilai, status, catatan); kolom catatan dihapus dari tabel
- [x] `InvoicesRelationManager` → `trans_sales_invoice_hd` (read-only; link ke resource invoice)

### 3.2 Custom Action di Sales Order

- [x] `BuatInvoiceAction` → arahkan ke custom page pembuatan invoice (lihat [invoice.md](invoice.md) §3.1); visible saat ada termin `ready_to_bill`. Service menolak bila SO sudah tidak `open` (18 November 2026)
- [x] `BuatProjectAction` → arahkan ke form Create Project; visible hanya jika SO berstatus `open`, belum punya Project, dan pengguna punya izin `Create:TransProjectHd` (PPIC, super_admin); SO tidak berubah status saat Project dibuat
- [x] `TutupSOAction` → modal select alasan + textarea catatan; visible saat SO `open` dan pengguna punya izin `Close:TransSalesOrderHd` (super_admin saja); panggil `CloseOrderService`

> Project berstatus `on_progress` langsung setelah dibuat. SO menjadi Selesai otomatis saat project 100% dan semua termin Lunas.

Policy Shield untuk Sales Order dan Invoice sudah dibuat, dan permission per role sudah dijalankan lewat `RoleSeeder` (terakhir 21 November 2026).

## 4. Notification

- [x] `TermReadyToBillNotification` — ke Finance tiap kali termin berpindah ke `ready_to_bill` karena progress project
- [ ] (Opsional) `SalesOrderCreatedNotification` — ke Marketing sebagai konfirmasi

## 5. Test

Test PHPUnit dihapus 15 November 2026. Cakupan sekarang lewat E2E: `flows/quotation-to-so.spec.ts` (SO otomatis, satu SO per quotation, termin Menunggu) dan `flows/konsultan-project.spec.ts` (Ready to Bill, penutupan otomatis, Tutup SO manual). Keduanya belum dijalankan; lihat [../testing/playwright-strategy.md](../testing/playwright-strategy.md).
