# Task 00 — Prasyarat

**Tujuan:** memastikan keputusan terbuka sudah dijawab dan dasar yang dipakai ulang sudah siap, sebelum menulis kode Support Service.

> Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`. Aturan umum ada di [task/README.md](../README.md).

## 1. Pertanyaan terbuka yang harus dijawab dulu

Lihat [README.md §3](README.md). Task yang bergantung diberi tanda **[Q1]**–**[Q6]**.

| No | Pertanyaan | Bawaan bila belum dijawab |
| --- | --- | --- |
| Q1 | Persentase termin desimal atau nominal | Ubah `trans_sales_term.percentage` ke `decimal(5,2)` (task 02 §5) |
| Q2 | Role Operator dan Supervisor | Role baru `Operator` dan `Supervisor`; operator wajib punya akun user |
| Q3 | LKH untuk tanggal lampau | **Diubah 6 Des 2026:** hanya hari yang sama. Tidak boleh mundur atau maju; hari yang terlewat dibiarkan tanpa LKH. Draft yang lewat tanggal terkunci; LKH Ditolak tetap boleh diperbaiki |
| Q4 | Nama di "Diperiksa oleh" | `supervisor_employee_id` di kontrak |
| Q5 | Periode yang ditangguhkan perlu laporan bertanda tangan untuk ditutup? | Ya, tetap wajib (laporan kosong ditandatangani) |
| Q6 | "Issue diselesaikan role pembuatnya" untuk semua tipe project? | Hanya Support Service |

- [ ] Jawaban Q1–Q6 dicatat di README §3 (ubah kolom "Bawaan" bila berbeda).

## 2. Dasar yang dipakai ulang (sudah ada)

| Bagian | Lokasi | Dipakai untuk |
| --- | --- | --- |
| Alur kerja tipe project | `ProjectCategory::SupportService`, `ms_project_type.category` | Membedakan project Support Service |
| Project issue | `OpenProjectIssueService`, `ResolveProjectIssueService`, `ProjectMutation::ensureRunning()` | Tunggakan dan hold layanan |
| Termin dan invoice | `TermStatus`, `CreateInvoiceFromTermsService`, `NotifyTermReadyToBillService` | Tagih di awal periode |
| Dokumen | `ms_document` | Lampiran LKH |
| Unggah bertanda tangan | `UploadSignedBastService` | Pola tutup periode |
| PDF | `PdfDocumentDataService`, `resources/views/pdf/*` | Laporan Pemeliharaan |
| Template Termin | `MsTermHd` / `ApplyTermTemplateService` | Template termin bulanan (task 02 §6) |

## 3. Pemeriksaan awal

- [ ] Tipe project Support Service sudah ada di `ProjectSeeder` dengan `category = support_service` (tambahkan bila belum, tanpa master workflow karena Support Service tidak memakai tahap).
- [ ] `CreateProjectFromSalesOrderService` tidak membuat tahap untuk project Support Service (cek cabang `isConstruction()` dan default Konsultan).
- [ ] `QuotationReadinessService` dan `ManageQuotationTermsService`: aturan "threshold tidak dobel" tidak cocok untuk 12 termin bulanan → disesuaikan di task 03 §1.
- [ ] `CheckTermReadyToBillService` tidak boleh menyentuh termin Support Service (pemicu Support Service adalah aktivasi periode) → task 03 §1.
