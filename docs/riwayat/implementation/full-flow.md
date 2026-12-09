# Implementation Map — Full Flow

> **Arsip, bukan acuan.** Digantikan [00-alur-umum.md](../../modul/00-alur-umum.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Scope:** Peta modul, dependensi, dan ringkasan progres implementasi modul Sales dan Project. Detail checklist per modul ada di file terpisah.

**Acuan:** [bisnis-type/konsultan.md](../bisnis-type/konsultan.md) (alur yang berlaku), [srs.md](../../srs.md), [database.md](../database.md), [filament-lifecycle-hook.md](../filament-lifecycle-hook.md)

**Status per 21 November 2026:** semua migration `Ran`. Service, resource Filament, PDF, dan dua notifikasi email sudah berjalan untuk Quotation, Sales Order, Project Konsultan, Invoice, Payment, dan BAST. DP wajib dihapus 15 November: Sales Order langsung Berjalan saat quotation disetujui. Test otomatis hanya E2E Playwright; PHPUnit (termasuk `tests/Feature/TransactionSchemaTest.php`) dihapus 15 November.

> Audit sebelumnya (11 Oktober 2026) mencatat service, resource, dan PDF belum dibuat. Itu sudah tidak berlaku.

## 1. Peta Modul

| Modul | File checklist | Entitas utama |
| --- | --- | --- |
| Quotation | [quotation.md](quotation.md) | `trans_sales_quotation_hd/dt` |
| Sales Order & Term | [sales-order-term.md](sales-order-term.md) | `trans_sales_order_hd/dt`, `trans_sales_term` |
| Project Konsultan | [../task/konsultan/](../../task/konsultan/README.md) | `trans_project_hd/dt`, `trans_project_monitoring`, `trans_project_issue` |
| Invoice | [invoice.md](invoice.md) | `trans_sales_invoice_hd/dt` |
| Payment | [payment.md](payment.md) | `trans_sales_payment` |
| BAST | [../task/bast/README.md](../../task/bast/README.md) | `trans_bast` |
| Status | [status-refactor.md](status-refactor.md) | `ms_status` dan enum `app/Enums/Status/` |
| PDF | [printout-pdf.md](printout-pdf.md) | Quotation, Invoice, Kwitansi, BAST |
| Email | [notification.md](notification.md) | `TermReadyToBillNotification`, `ProjectCreatedNotification` |

## 2. Dependensi antar Modul

```
Quotation ──Disetujui──► Sales Order Berjalan (termin Menunggu)
                               │
                               ▼
                    PPIC buat Project (tahap dari workflow)
                               │
                 progress ≥ threshold ──► termin Siap Ditagih
                               │
                               ▼
                 Invoice (tahap Selesai terkunci) ──► Payment Confirmed ──► termin Lunas
                               │
       progress 100% + semua termin Lunas ──► Project Selesai + Sales Order Selesai
```

Termin dengan threshold 0% menjadi Siap Ditagih begitu project dibuat. Project dan Sales Order juga dapat diakhiri lewat Tutup SO manual (super_admin), yang membatalkan project.

## 3. Prasyarat

| Item | Status | Catatan |
| --- | --- | --- |
| Enum `AutoCodePrefix` (QUO/SO/PRO/INV/PAY, plus BAST) | [x] | |
| Enum status di `app/Enums/Status/` | [x] | 9 tipe di `StatusSeeder`: quotation, order, project, project_dt, project_issue, term, invoice, payment, bast |
| `StatusSeeder` (dipanggil `SanitraMasterSeeder`) | [x] | 29 status aktif per 21 November 2026 |
| `barryvdh/laravel-dompdf` | [x] | 3.1.2 |
| `pxlrbt/filament-excel` | [x] | Export Excel di halaman List |
| `SanitraTransactionSampleSeeder` | [x] | Tidak dipanggil `DatabaseSeeder`. **Isinya masih model DP lama** (termin "DP" threshold 0, invoice DP); perlu disesuaikan bila akan dipakai lagi untuk UAT |

## 4. Ringkasan Progres per Modul

| Modul | Schema & Model | Service | Filament | PDF | Notifikasi | E2E |
| --- | --- | --- | --- | --- | --- | --- |
| Quotation | [x] | [x] | [x] | [x] | — | `quotation-to-so` lulus 22 Nov |
| Sales Order & Term | [x] | [x] | [x] | — | [x] Ready to Bill | Lewat `quotation-to-so` dan `konsultan-project` |
| Project Konsultan | [x] | [x] | [x] | — | [x] Project dibuat | `konsultan-project` lulus 22 Nov |
| Project Konstruksi (centang, Planning, Kurva S) | [x] | [x] | [x] | [x] Kurva S | [x] Project dibuat | `konstruksi-project`, `konstruksi-planning`, `konstruksi-s-curve` lulus 22 Nov |
| Invoice | [x] | [x] | [x] | [x] | — | Lewat `konsultan-project` |
| Payment | [x] | [x] | [x] | [x] Kwitansi | — | Lewat `konsultan-project` |
| BAST | [x] | [x] | [x] | [x] | — | Lulus 2 test (Teknis), 22 Nov |

Status E2E lengkap ada di [../testing/playwright-strategy.md](../testing/playwright-strategy.md).

## 5. Belum dikerjakan

- [ ] Tipe project Konstruksi (checklist tahap, Planning, Kurva S). Lihat [../work/2026-11-09.md](../work/2026-11-09.md).
- [ ] Support Service (kontrak, periode, laporan harian). Termasuk kontrak (Penawaran Tambahan ditandatangani, DP dibayar); belum dikerjakan.
- [ ] Email ke klien (quotation, invoice, kwitansi). Lihat [../agent-briefing.md](../agent-briefing.md) §4 template A.
- [ ] Scheduler pengingat invoice jatuh tempo.
- [ ] Import master data.
- [ ] `trans_sales_term.percentage` desimal dan `trigger_type` (ditunda sampai Support Service; [srs.md](../../srs.md) §3 no. 4).
