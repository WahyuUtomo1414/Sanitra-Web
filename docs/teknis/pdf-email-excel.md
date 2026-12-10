# PDF, Email, dan Excel

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. PDF

PDF dibuat DomPDF saat tombol ditekan dan langsung diunduh. File-nya tidak disimpan.

| Dokumen | Template di `resources/views/pdf` | Penyusun data | Tersedia saat |
| --- | --- | --- | --- |
| Quotation | `quotation` | `QuotationPdfDataService` | Draft yang sudah lengkap, dan semua status setelahnya |
| Invoice | `invoice` | `InvoicePdfDataService` | Selalu |
| Kwitansi | `receipt` | `ReceiptPdfDataService` | Pembayaran Terkonfirmasi |
| BAST | `bast` | `BastPdfDataService` | Selalu |
| Kurva S | `s-curve` (landscape) | `ProjectSCurvePdfDataService` | Planning sudah Final |
| Laporan Pemeliharaan | `maintenance-report` (landscape) | `BuildMaintenanceReportService` | Periode Berjalan atau Ditutup |

Kop, gaya, tanda tangan, dan kaki halaman ada di `pdf/partials`. Data bersama (logo, penanda tangan, ringkasan pajak) berasal dari `PdfDocumentDataService`.

Aturan isi:

- **Penanda tangan** adalah PIC di master Perusahaan. Bila kosong, yang tercetak garis titik-titik.
- **PPN** diambil dari nilai tersimpan. Pada tarif 11%, dokumen menampilkan DPP Nilai Lain 11/12 dengan PPN 12%; hasilnya sama.
- **Baris invoice** ditampilkan sebagai DPP. Selisih pembulatan masuk ke baris terakhir.
- **Mohon Bayar dan Sisa Tagihan** adalah total dikurangi pembayaran terkonfirmasi.
- **Masa berlaku quotation** tertulis 30 hari di template, bukan dari kolom database.

## 2. Email

Semua email bersifat internal dan dikirim ke `ms_employee.email`, bukan `users.email`. Aplikasi tidak mengirim email ke klien; Marketing mengirimnya sendiri (keputusan 10 Desember 2026).

| Email | Pemicu | Penerima |
| --- | --- | --- |
| Termin siap ditagih | Termin menjadi Siap Ditagih | Finance |
| Project dibuat | PPIC membuat project | PPIC, Teknis, dan PIC project |
| Invoice jatuh tempo | Jadwal harian 07:00: jatuh tempo dalam 3 hari atau sudah lewat | Finance |
| Perpanjangan kontrak | Jadwal harian 07:00: 3 bulan sebelum berakhir, sekali per kontrak | Marketing |

Email dari halaman dikirim setelah halaman merespons (`defer()`), jadi pengguna tidak menunggu dan server tidak perlu queue worker. Email dari perintah terjadwal dan tombol Test Email dikirim langsung. Kegagalan dicatat ke log dan tidak membatalkan transaksi.

Class-nya ada di `app/Notifications` dan `app/Mail` (turunan `SanitraMail`), tampilannya di `resources/views/emails`.

## 3. Excel

| Fitur | Class |
| --- | --- |
| Unduh Excel dari tabel | `FilamentTableExcelExport` |
| Template dan import master | `MasterDataTemplateExport`, `app/Imports`; aturannya di [master-data.md](../modul/master-data.md) |
| Unduh dan import planning | `ProjectPlanningExport`, `ImportProjectPlanningService`; aturannya di [konstruksi.md](../modul/konstruksi.md) |

Teks yang diawali `=` selalu ditulis sebagai teks, bukan rumus (`FormulaSafeValueBinder`). Ini mencegah data pengguna dijalankan sebagai rumus saat file dibuka.

## 4. Jebakan

- **DomPDF tidak memuat gambar dari URL.** Logo disisipkan sebagai data base64, grafik sebagai SVG.
- **Font bawaan PDF tidak punya simbol `−`, `▲`, dan `▶`.** Pakai `-` dan teks biasa.
- **Email memakai logo perusahaan pertama** di database, bukan perusahaan pada transaksinya.

## 5. Memeriksa template PDF

Perintah ini hanya membaca database dan menulis satu file contoh:

```bash
php artisan tinker --execute 'file_put_contents(storage_path("app/contoh-invoice.pdf"), Barryvdh\DomPDF\Facade\Pdf::loadView("pdf.invoice", app(App\Services\Invoice\InvoicePdfDataService::class)->execute(App\Models\TransSalesInvoiceHd::first()))->setPaper("a4")->output());'
```
