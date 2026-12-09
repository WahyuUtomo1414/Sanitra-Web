# Printout PDF — Quotation, Invoice, Kwitansi, BAST

> **Arsip, bukan acuan.** Digantikan [pdf-email-excel.md](../../teknis/pdf-email-excel.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Berlaku sejak:** 15 November 2026. Dokumen ini menggantikan uraian "desain corporate navy" di [quotation.md](quotation.md) §4 dan [invoice.md](invoice.md) §4.

**Acuan tampilan:** contoh faktur dan kwitansi dari Sanitra (kop logo kiri, pita tanggal abu-biru, ringkasan pajak di kanan, catatan miring di kiri).

Ketiga dokumen dirender dengan `barryvdh/laravel-dompdf`, kertas A4 potret, dan diunduh lewat `response()->streamDownload()`.

## 1. Daftar dokumen

| Dokumen | Sumber data | Template | Service data | Tombol | Tersedia saat | Nama file |
| --- | --- | --- | --- | --- | --- | --- |
| Quotation | `TransSalesQuotationHd` | `pdf/quotation.blade.php` | `Quotation\QuotationPdfDataService` | Download PDF (View dan Edit quotation) | Draft dan siap menurut `QuotationReadinessService` | `QUO-26-11-0001.pdf` |
| Invoice | `TransSalesInvoiceHd` | `pdf/invoice.blade.php` | `Invoice\InvoicePdfDataService` | Download PDF (View invoice) | Selalu | `invoice-INV-26-10-0001.pdf` |
| Kwitansi | `TransSalesPayment` | `pdf/receipt.blade.php` | `Payment\ReceiptPdfDataService` | Download Kwitansi (View pembayaran) | Pembayaran berstatus `confirmed` | `kwitansi-PAY-26-10-0001.pdf` |
| BAST | `TransBast` | `pdf/bast.blade.php` | `Bast\BastPdfDataService` | Download PDF (View BAST) | Semua status | `BAST-26-11-0001.pdf` |
| Kurva S (paket C) | `TransProjectHd` dengan planning final | `pdf/s-curve.blade.php` (A4 **landscape**) | `Project\ProjectSCurvePdfDataService` | Unduh PDF (halaman Kurva S) | Project Konstruksi dengan planning final | `Kurva-S-PRO-26-11-0001.pdf` |

Invoice adalah tagihan dan terbit sebelum klien membayar. Kwitansi adalah bukti penerimaan uang dan hanya ada setelah pembayaran dikonfirmasi. `ReceiptPdfDataService` menolak pembayaran yang belum dikonfirmasi dengan `DomainException`.

## 2. Bagian yang dipakai bersama

Semua ada di `resources/views/pdf/partials/`. Ubah di sini agar ketiga dokumen ikut berubah.

| File | Isi |
| --- | --- |
| `styles.blade.php` | Seluruh CSS: kop, blok penerima, pita tanggal, tabel rincian, catatan, ringkasan, tanda tangan, kaki halaman |
| `header.blade.php` | Kop: logo kiri, nama badan hukum dan alamat di tengah, judul dan nomor dokumen di kanan. Parameter: `title`, `number` |
| `signature.blade.php` | Blok tanda tangan perusahaan di kanan bawah |
| `footer.blade.php` | Kaki halaman tetap: label dokumen di kiri, nomor halaman di kanan. Parameter: `label` |

Kwitansi memakai `styles` dan `footer`, tetapi kopnya sendiri (identitas perusahaan di kiri, logo di kanan) mengikuti contoh kwitansi.

`App\Services\Shared\PdfDocumentDataService` menyediakan data bersama:

| Method | Hasil |
| --- | --- |
| `company(?MsCompany)` | `company`, `logoData` (logo sebagai data URI base64, karena dompdf tidak memuat berkas jarak jauh), `signerName`, `signerTitle` |
| `totals($vatType, $vatAmount, $grandTotal)` | Baris ringkasan pajak (lihat §4) |
| `money($amount)` | Format `12.654.000,00`: dibulatkan ke rupiah penuh, dua desimal nol |

`IndonesianMoneyFormatter::terbilang()` mengubah nominal menjadi huruf untuk kwitansi, misalnya `DUA BELAS JUTA ENAM RATUS LIMA PULUH EMPAT RIBU RUPIAH`.

## 3. Susunan tiap dokumen

### 3.1 Invoice

1. Kop dengan judul "Faktur" dan nomor invoice.
2. Kiri: **Alamat Penagihan** (nama dan alamat klien). Kanan: pita **Tanggal · Mohon Bayar · Jatuh Tempo**.
3. Baris rujukan: No. Sales Order, No. Project, Nama Project.
4. Tabel: Keterangan (nama termin dan catatannya), Termin (persentase), Jumlah.
5. Kiri: nomor rujukan, rekening tujuan (`bankAccount`), email konfirmasi (`ms_company.email`), catatan invoice. Kanan: ringkasan pajak dan **Sisa Tagihan**.
6. Tanda tangan perusahaan.

Aturan angka:

- **Mohon Bayar** dan **Sisa Tagihan** = total invoice dikurangi pembayaran berstatus `confirmed`.
- **Jumlah per baris ditampilkan sebagai DPP** (nilai termin × DPP ÷ total), supaya jumlah baris sama dengan "DPP AWAL". Selisih pembulatan dibebankan ke baris terakhir.

### 3.2 Quotation

1. Kop dengan judul "Penawaran" dan nomor quotation.
2. Kiri: **Kepada Yth.** Kanan: pita **Tanggal · Total Penawaran · Berlaku Sampai** (tanggal quotation + 30 hari).
3. Baris rujukan: Jenis Pekerjaan, Kontak Kami (PIC internal klien), Telepon perusahaan.
4. Tabel: Keterangan (nama item dan catatan), Qty dengan satuan, Harga, Diskon (hanya bila ada baris berdiskon), Jumlah.
5. Kiri: empat syarat baku dan catatan quotation. Kanan: Total Diskon (bila ada) dan ringkasan pajak.
6. Tabel **Skema Pembayaran**: nama termin, persentase, pemicu, nilai. Threshold 0 ditulis "Saat pekerjaan dimulai", selain itu "Progress pekerjaan N%".
7. Tanda tangan perusahaan.

### 3.3 Kwitansi

1. Identitas perusahaan (alamat, telepon, email, website) di kiri, logo di kanan.
2. Judul **KWITANSI** dan nomor (kode pembayaran).
3. Telah Diterima Dari (klien), Banyaknya Uang (terbilang), Untuk Pembayaran (`Sales Invoice #kode`).
4. Kotak **Jumlah** berlatar oranye di kiri; tanggal pembayaran, nama perusahaan, dan tanda tangan di kanan.

### 3.4 BAST

Isi mengikuti `Contoh BAST.docx` dari Sanitra; kop memakai kop bersama (logo, identitas perusahaan, nomor dokumen).

1. Kop dengan judul "BAST" dan nomor.
2. Judul tengah **BERITA ACARA SERAH TERIMA PEKERJAAN (BAST)** dan nomor.
3. Kalimat pembuka: hari, tanggal, dan nama perusahaan.
4. Nama Pekerjaan, Periode Pekerjaan (`mulai s.d. selesai`), Laporan Pekerjaan.
5. Kalimat penutup, lalu tempat dan tanggal.
6. Dua kolom tanda tangan: pihak yang menyerahkan (perusahaan, nama dan jabatan karyawan) dan pihak yang menerima (klien, nama dan jabatan penerima).

Rincian modulnya ada di [task/bast/README.md](../../task/bast/README.md).

### 3.5 Kurva S

1. Kop bersama (`header`), judul "Kurva S" dan nomor project; kaki halaman berisi tanggal cetak.
2. Identitas: nama project, klien, periode, PIC, versi planning dan tanggal final, pemfinalisasi.
3. Empat kotak ringkasan: minggu acuan, rencana s.d. minggu ini, realisasi, deviasi beserta label (Lebih cepat / Sesuai, Sedikit terlambat, Terlambat; ambang `SCurveResult::LATE_THRESHOLD` = −5).
4. Grafik SVG dari `Project\SCurve\SCurveSvgRenderer`, disisipkan sebagai `<img src="data:image/svg+xml;base64,...">`. Garis rencana putus-putus abu, realisasi hijau tegas, minggu kendala diarsir kuning. Render diuji di DomPDF 3.1.6 (21 November 2026).
5. Tabel per minggu (`thead` diulang tiap halaman), lalu daftar kendala bila ada.

Font inti DomPDF (Helvetica) tidak punya glyph `−`, `▲`, dan `▶`; PDF memakai `-` dan teks `(kini)`. Halaman web tetap memakai simbol tersebut.

## 4. Ringkasan pajak

DPP dihitung sebagai total dikurangi PPN, sehingga rumusnya sama untuk PPN Include dan Exclude.

| Kondisi | Baris yang tampil |
| --- | --- |
| Tanpa PPN | TOTAL |
| Tarif `sanitra.vat_rate` = 0,11 | DPP AWAL · DPP NILAI LAIN : 11/12 × DPP Awal · PPN 12.0% · TOTAL |
| Tarif lain | DPP AWAL · PPN N% · TOTAL |

Penyajian "DPP Nilai Lain 11/12 dengan PPN 12%" menghasilkan nilai yang sama dengan tarif efektif 11% yang dipakai perhitungan sistem. Nilai PPN di dokumen diambil dari `vat_amount` yang tersimpan, bukan dihitung ulang.

## 5. Penanda tangan

Nama dan jabatan diambil dari PIC di master Perusahaan (`ms_company.pic_employee_id` → `MsEmployee.name` dan `position`). Bila PIC kosong, dokumen mencetak garis titik-titik. Untuk mencetak nama direktur, isi PIC perusahaan.

## 6. Perbedaan dari contoh Sanitra

| Hal | Di contoh | Di sistem | Alasan |
| --- | --- | --- | --- |
| Baris di bawah pita tanggal | Tgl Pengiriman, Cara Pengiriman, Tracking No | No. Sales Order, No. Project, Nama Project | Sanitra menjual jasa, bukan barang kiriman |
| Nomor kwitansi | Nomor invoice | Kode pembayaran (`PAY/...`) | Dua pembayaran untuk satu invoice tidak boleh bernomor sama |
| Kolom tabel invoice | Qty, Harga, Jumlah | Termin (persentase), Jumlah | Baris invoice adalah termin, bukan barang |
| Nomor halaman | Page 1 of 1 | Halaman 1 | dompdf tidak mendukung jumlah halaman lewat CSS |

Dihapus dari versi lama: paragraf surat pembuka dan penutup quotation, kolom tanda tangan klien, dan syarat "setelah Down Payment dikonfirmasi" (DP tidak lagi wajib).

## 7. Belum dikerjakan

- **Pengiriman dokumen lewat email ke klien.** Sistem belum punya email ke klien; email yang ada hanya internal (termin siap ditagih, project dibuat). Menunggu keputusan: tombol kirim manual atau otomatis.
- **Tampilan belum diuji lewat E2E.** Ketiga dokumen sudah dirender dari data lokal dan diperiksa secara visual.

## 8. Cara memeriksa setelah mengubah template

Render satu dokumen ke berkas tanpa lewat browser (hanya membaca database):

```sh
php artisan tinker --execute 'file_put_contents(storage_path("app/contoh-invoice.pdf"), Barryvdh\DomPDF\Facade\Pdf::loadView("pdf.invoice", app(App\Services\Invoice\InvoicePdfDataService::class)->execute(App\Models\TransSalesInvoiceHd::first()))->setPaper("a4")->output());'
```

Ganti view, service, dan model untuk quotation (`pdf.quotation`, `QuotationPdfDataService`, `TransSalesQuotationHd`) atau kwitansi (`pdf.receipt`, `ReceiptPdfDataService`, `TransSalesPayment`).
