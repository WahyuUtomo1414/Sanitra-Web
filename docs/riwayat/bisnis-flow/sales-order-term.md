# Business Flow — Sales Order & Term

> **Arsip, bukan acuan.** Digantikan [sales-order-termin.md](../../modul/sales-order-termin.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status:** Alur target SRS v2.0 · **Acuan:** [SRS v2.0](../../srs.md), [full-flow.md](full-flow.md), [database.md](../database.md), [quotation.md](quotation.md), [invoice.md](invoice.md)

Entitas: `trans_sales_order_hd` + `trans_sales_order_dt` + `trans_sales_term`. Tim pelaksana: **Sistem** (generate SO otomatis, bind termin, transisi status SO otomatis) dengan konfirmasi dari **Marketing**.

## 1. Peran & Tanggung Jawab

| Aktor | Tanggung jawab |
| --- | --- |
| Sistem | Generate Sales Order otomatis saat quotation Approved, bind termin ke SO, buat SO langsung berstatus `open` |
| Marketing | Memastikan konten quotation yang jadi dasar SO sudah benar; tidak boleh mengubah SO (hanya revisi di Quotation yang dikembalikan ke Draft) |
| super_admin (Owner) | Lihat semua; Tutup SO manual |
| PPIC | Lihat; Buat Project dari SO |
| Finance | Lihat; Buat Invoice dari termin Siap Ditagih |
| Teknis | Read-only |

## 2. Sales Order

### 2.1 Konsep

Sales Order adalah **kontrak penjualan** yang di-generate otomatis saat Quotation Approved. SO menjadi acuan untuk termin, project, invoice, dan payment. Item di SO **tidak bisa diubah** (hanya snapshot). Quotation yang sudah Approved juga tidak dapat direvisi; perubahan item setelah SO terbentuk belum menjadi bagian alur ini.

### 2.2 Alur Status

```mermaid
stateDiagram-v2
    [*] --> Open: Quotation Approved
    Open --> Closed: Project Selesai + semua termin Lunas (otomatis)
    Open --> Closed: Tutup manual (super_admin)
    Closed --> [*]
```

**Badge status saat `closed`** bergantung pada `close_reason`:
- `completed` → label "Selesai" (hijau)
- `manual` → label "Ditutup" (abu-abu)

**Catatan:** SO langsung Berjalan saat quotation disetujui.

### 2.3 Ringkasan Status Pembayaran (Computed)

Tidak ada kolom tersendiri untuk status pembayaran SO. Ringkasan dihitung secara komputasi dari metode `paymentSummary()` pada model (bukan kolom database) — dibaca dari status termin SO.

| Hasil | Kondisi |
| --- | --- |
| Lunas | Semua termin berstatus `paid` |
| Dibayar Sebagian | Sebagian termin berstatus `paid` |
| Belum Dibayar | Tidak ada termin yang `paid` |

### 2.4 Field Sales Order Header (`trans_sales_order_hd`)

| Field | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `code` | varchar(50) | tidak | Format `SO/YY/MM/0001` (prefix baru) |
| `transaction_date` | date | tidak | Tanggal saat SO dibuat ketika quotation disetujui |
| `quotation_hd_id` | FK `trans_sales_quotation_hd` | tidak | **Unique** — satu quotation hanya satu SO (BR-17) |
| `client_id` | FK | tidak | Disalin dari quotation |
| `project_type_id` | FK | tidak | Disalin dari quotation |
| `company_id` | FK | tidak | Disalin dari quotation |
| `payment_type` | varchar(50) | tidak | Disalin dari quotation |
| `vat_type` | varchar(50) | tidak | Disalin dari quotation |
| `vat_amount` | decimal(20,6) | tidak | Disalin dari quotation |
| `discount_total` | decimal(20,6) | tidak | Disalin dari quotation |
| `subtotal` | decimal(20,6) | tidak | Disalin dari quotation |
| `grand_total` | decimal(20,6) | tidak | Disalin dari quotation |
| `notes` | text | ya | Catatan tambahan |
| `close_reason` | varchar(32) | ya | Alasan yang dicatat saat SO ditutup; null saat belum closed |
| `close_notes` | text | ya | Catatan tambahan saat SO ditutup manual; null bila tidak ada |
| `status_id` | FK status tipe `order` | tidak | Langsung `open` saat dibuat; menjadi `closed` otomatis (project Selesai dan semua termin Lunas) atau lewat Tutup SO manual. Status `draft` (Menunggu DP) dihapus 15 November 2026. |

### 2.5 Detail Item (`trans_sales_order_dt`)

Snapshot dari `trans_sales_quotation_dt` saat SO dibuat.

| Field | Tipe | Keterangan |
| --- | --- | --- |
| `order_hd_id` | FK | Header SO |
| `quotation_dt_id` | FK `trans_sales_quotation_dt` | Pointer ke baris sumber (audit) |
| `item_id` | FK `ms_item` | — |
| `unit_id` | FK `ms_unit` | — |
| `qty` | integer | Disalin |
| `unit_price` | decimal(20,6) | Disalin |
| `discount` | decimal(20,6) | Disalin |
| `total_price` | decimal(20,6) | Disalin |
| `notes` | text | Disalin |

### 2.6 Service: `CreateSalesOrderFromQuotationService`

**Dipanggil dari:** `ApproveQuotationService::execute()` dalam satu `DB::transaction` (BR-17).

**Langkah:**

1. **Guard:** quotation status = `sent`. Jika sudah pernah punya SO (unique FK), lempar `DomainException`.
2. **Buat HD:** copy semua field finansial dari `trans_sales_quotation_hd` ke `trans_sales_order_hd`. Generate `code` via `GenerateCodeService(AutoCodePrefix::TransSalesOrderHd)`.
3. **Copy item:** salin seluruh `trans_sales_quotation_dt` ke `trans_sales_order_dt`.
4. **Bind termin:** update `trans_sales_term` yang terkait quotation — set `order_hd_id`, hitung `amount = percentage × grand_total / 100`, dan transisi status:
   - Semua termin berstatus `pending`.
5. **Set status SO:** `open`.

### 2.7 Pembuatan Project

- PPIC (atau super_admin) membuat Project dari SO `open` yang belum memiliki Project, tanpa menunggu pembayaran apa pun.

Form Project meminta `pic_employee_id`, `project_name`, `start_date`, dan `end_date`. Service `CreateProjectFromSalesOrderService` memeriksa status SO = `open` dan belum ada Project, menyalin `client_id`, `company_id`, `project_type_id` dari SO, membuat kode Project dengan status awal **`on_progress`** (bukan `open`), lalu memanggil `CreateProjectStagesService` untuk menyalin workflow menjadi tahap dalam satu transaksi database. Setelah itu `CheckTermReadyToBillService` dijalankan dengan progress 0, sehingga termin threshold 0% langsung Siap Ditagih. Status SO **tidak berubah** saat Project dibuat.

### 2.8 Penutupan SO

**Otomatis:** `CompleteProjectService` (dipanggil setelah pembayaran dikonfirmasi) mengubah project menjadi Selesai dan SO menjadi `closed` dengan `close_reason = completed` bila progress 100% dan semua termin Lunas.

**Manual (`CloseOrderService`):** action Tutup SO di halaman SO, hanya untuk pemegang izin `Close:TransSalesOrderHd` (super_admin). Guard:
1. Status SO harus `open`.
2. Tidak ada invoice dengan status `unpaid`.
3. Jika SO punya project berstatus `on_progress` → project diubah ke `cancelled` sebelum SO ditutup.

## 3. Term

### 3.1 Konsep

Term (termin) menyatakan **tahapan penagihan** atas Sales Order. Disusun di Quotation, dikelola di SO. Satu termin punya `percentage` dan `progress_threshold`. Nilai (`amount`) dibekukan saat SO dibuat. Setiap invoice termin dibayar penuh; tidak ada cicilan atas satu invoice pada alur saat ini.

### 3.2 Alur Status

```mermaid
stateDiagram-v2
    [*] --> Draft: Marketing susun di Quotation
    Draft --> Pending: SO dibuat (quotation Approved)
    Pending --> ReadyToBill: Progress ≥ threshold
    ReadyToBill --> Invoiced: Masuk invoice aktif
    Invoiced --> Paid: Invoice lunas
    Invoiced --> ReadyToBill: Invoice di-void (BR-09)
    Paid --> [*]
```

### 3.3 Daftar Status Termin (tipe `term`)

| Code | Nama | Keterangan |
| --- | --- | --- |
| `draft` | Draft | Termin masih di quotation, belum disetujui |
| `pending` | Pending | Threshold belum tercapai |
| `ready_to_bill` | Ready to Bill | Threshold tercapai, siap invoice |
| `invoiced` | Invoiced | Sudah masuk invoice aktif |
| `paid` | Paid | Invoice lunas dari payment Confirmed |

### 3.4 Field Termin (`trans_sales_term`)

Termin disusun di quotation. Saat dibuat, FK `order_hd_id` masih **NULL**; diisi otomatis saat SO dibuat (BR-16).

| Field | Tipe | Keterangan |
| --- | --- | --- |
| `quotation_hd_id` | FK | Wajib |
| `order_hd_id` | FK, nullable | Diisi otomatis saat SO dibuat (BR-16) |
| `sequence` | integer | Urutan tampil |
| `term_name` | varchar(128) | Bebas, mis. `Termin 1`, `Pelunasan` |
| `percentage` | integer 0–100 | Persentase (BR-01) |
| `amount` | decimal(20,6) | **0 saat Draft**; dihitung dan dikunci saat SO dibuat (BR-02) |
| `progress_threshold` | integer 0–100 | Threshold progress agar Ready to Bill |
| `notes` | text | Catatan |
| `status_id` | FK status tipe `term` | Default `draft` |

### 3.5 Logika Transisi Otomatis `pending → ready_to_bill`

Transisi dicek pada dua titik (BR-04) lewat `CheckTermReadyToBillService`:

1. Saat Project dibuat (`CreateProjectFromSalesOrderService`, progress 0).
2. Setiap kali progress project berubah (service tahap project, misalnya `UpdateProjectStageStatusService`).

Saat SO dibuat tidak ada pengecekan; semua termin berstatus `pending`.

Pseudocode cek threshold:

```php
foreach ($order->terms()->whereRelation('status', 'code', 'pending')->get() as $term) {
    if ($project->progress_percentage >= $term->progress_threshold) {
        $term->update(['status_id' => $this->getStatusId('term', 'ready_to_bill')]);
        // email ke Finance via TermReadyToBillNotification
    }
}
```

**Catatan:** termin tidak jadi Ready to Bill jika sudah masuk invoice aktif (dicek via `trans_sales_invoice_dt`).

### 3.6 Termin threshold 0%

- Sejak 15 November 2026 tidak ada konsep DP wajib. Termin threshold 0% adalah termin biasa yang ditagih paling awal.
- Threshold 0% menjadi `ready_to_bill` saat project dibuat, bukan saat SO dibuat.
- Threshold 0% opsional dan harus unik, sama seperti threshold lain.
- Untuk Full Payment, satu termin 100% dapat memakai threshold 0–100%.

## 4. Service Pendamping

| Service | Lokasi | Fungsi |
| --- | --- | --- |
| `CreateSalesOrderFromQuotationService` | `Services/SalesOrder/` | Copy HD/DT, bind termin, set status SO `open` — satu DB transaction (BR-17) |
| `CheckTermReadyToBillService` | `Services/SalesOrder/` | Cek termin pending yang melewati threshold progress; dipicu saat Project dibuat dan saat progress tahap berubah |
| `CloseOrderService` | `Services/SalesOrder/` | Tutup SO (`closed`) dengan `close_reason` + `close_notes`; guard tidak ada invoice unpaid; cancel project on_progress |

## 5. Business Rules yang Dijaga

| Kode | Aturan singkat |
| --- | --- |
| **BR-02** | `amount` termin = persentase × grand total quotation; dihitung dan dikunci saat Sales Order dibuat |
| **BR-04** | Termin Ready to Bill saat `progress ≥ threshold` dan belum di invoice aktif |
| **BR-13** | SO ditutup otomatis saat project Selesai (progress 100%) dan semua termin `paid` (`CompleteProjectService`). |
| **BR-15** | SO langsung Berjalan saat quotation disetujui. Threshold 0% opsional dan siap ditagih saat project dibuat. |
| **BR-16** | Termin disusun di Quotation; setelah Approved dikelola dari Sales Order |
| **BR-17** | Pembuatan Sales Order dalam satu DB transaction (satu Quotation → satu SO → satu Project) |

Daftar BR lengkap ada di [full-flow.md §3](full-flow.md).
