# Quotation

> **Dicek ke kode:** 9 Desember 2026, commit `9b01601`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Quotation adalah penawaran harga ke klien: item, PPN, dan skema termin. Marketing menyusunnya selama Draft, mengirimnya, lalu mencatat jawaban klien. Begitu disetujui, Sales Order langsung dibuat dan quotation terkunci.

Tipe project dipilih di quotation dan menentukan dua hal: perusahaan penerbit (bawaan, boleh diganti) dan alur kerja project nanti (Konsultan, Konstruksi, atau Support Service). Perusahaan penerbit yang dipilih ikut ke Sales Order dan project, jadi PIC dan Teknis yang melihat project mengikuti perusahaan itu.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Marketing | Mengisi tipe project, tanggal, klien, dan PPN | Quotation Draft bernomor `QUO/YY/MM/0001`. Perusahaan terisi dari tipe project dan boleh diganti |
| 2 | Marketing | Menambah item: unit, jumlah, harga, diskon baris | Total dihitung ulang |
| 3 | Marketing | Menyusun termin manual atau lewat **Pakai Template** | Nominal termin dihitung dari grand total |
| 4 | Marketing | **Kirim Quotation** | Dikirim. Aplikasi hanya mengubah status; tidak ada email ke klien |
| 5 | Marketing | Mencatat jawaban klien: setuju, tolak, atau revisi | Disetujui dan Sales Order dibuat, Ditolak, atau kembali Draft |

Super Admin juga bisa menjalankan semua langkah ini.

## 3. Status

| Dari | Ke | Pemicu | Syarat |
| --- | --- | --- | --- |
| – | `draft` Draft | Quotation dibuat | |
| Draft | `sent` Dikirim | `SendQuotationService` | Lolos pemeriksaan kesiapan (BR-01) |
| Dikirim | `draft` Draft | `ReviseQuotationService` | |
| Dikirim | `approved` Disetujui | `ApproveQuotationService` | Sales Order berhasil dibuat |
| Dikirim | `rejected` Ditolak | `RejectQuotationService` | |

Disetujui dan Ditolak adalah status akhir.

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| BR-01 | Sebelum dikirim, quotation punya minimal satu item dan total termin tepat 100%. Konsultan dan Konstruksi: ambang progres antartermin tidak boleh sama. Support Service: minimal 12 termin. | `QuotationReadinessService` |
| BR-11 | Header, item, dan termin hanya bisa diubah saat Draft. Hapus juga hanya saat Draft. | `EditTransSalesQuotationHd`, `ManageQuotationItemsService`, `ManageQuotationTermsService`, `TransSalesQuotationHdResource` |
| BR-12 | Revisi mengembalikan Dikirim ke Draft dengan nomor yang sama. Tidak ada versi quotation. | `ReviseQuotationService` |
| BR-14 | Tarif PPN berasal dari `SANITRA_VAT_RATE`. Quotation ber-PPN gagal dihitung bila tarifnya kosong. | `RecalculateQuotationService` |
| BR-17 | Persetujuan dan pembuatan Sales Order berjalan dalam satu transaksi database. Satu quotation satu Sales Order. | `ApproveQuotationService` |

Aturan yang tidak punya kode lama:

- Unit harus terdaftar dan aktif untuk item itu. Diskon tidak boleh melebihi jumlah × harga (`ManageQuotationItemsService`).
- Pilihan item disaring menurut alur kerja tipe project. Saringan ini ada di form, tidak di service.
- Quotation bertanggal di masa depan belum bisa disetujui, karena Sales Order memakai tanggal hari ini (`CreateSalesOrderFromQuotationService`).
- Menghapus quotation Draft bersifat permanen, termasuk item dan terminnya. Bila nomornya yang terakhir di bulan itu, nomor dipakai lagi (`TransSalesQuotationHdsTable::discardDraft()`).
- `payment_type` selalu diisi `Termin` dan tidak tampil di form.

### Perhitungan

`r` adalah tarif PPN, misalnya `0.11`. Semua nominal dihitung dengan bcmath 6 desimal.

| Nilai | Rumus |
| --- | --- |
| Total baris | `qty × unit_price − discount` |
| `subtotal` | Jumlah total baris, sudah setelah diskon |
| `discount_total` | Jumlah diskon baris. Hanya informasi, tidak dikurangkan lagi |
| PPN `none` | 0, dan grand total = subtotal |
| PPN `include` | `subtotal × r ÷ (1 + r)`, dan grand total = subtotal |
| PPN `exclude` | `subtotal × r`, dan grand total = subtotal + PPN |
| Nominal termin | `grand_total × persentase ÷ 100`. Bila total sudah 100%, termin terakhir menerima sisa pembulatan |

Aturan termin dan template dijelaskan di [sales-order-termin.md](sales-order-termin.md).

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/Quotation/` |
| Model dan tabel | `TransSalesQuotationHd` (`trans_sales_quotation_hd`), `TransSalesQuotationDt` (`trans_sales_quotation_dt`), `TransSalesTerm` (`trans_sales_term`) |
| Enum | `Status/QuotationStatus`, `VatType` |
| Halaman | `app/Filament/Resources/TransSalesQuotationHds/`; item dan termin ada di relation manager |
| PDF | `QuotationPdfDataService`, lihat [pdf-email-excel.md](../teknis/pdf-email-excel.md) |

| Izin `:TransSalesQuotationHd` | Role selain Super Admin |
| --- | --- |
| `Create`, `Update`, `Delete`, `Send`, `Approve`, `Revise`, `Reject` | Marketing |
| `ViewAny`, `View` | Marketing, Finance |

Ubah dan hapus juga memeriksa role Marketing atau Super Admin langsung di resource. Memberi izin `Update` ke role lain lewat Shield saja tidak cukup.

## 6. Jebakan

- **Urutan di `ApproveQuotationService` penting.** Sales Order dibuat dulu, baru status menjadi Disetujui, karena pembuat Sales Order mensyaratkan quotation masih Dikirim.
- **Termin yang dihapus tetap memegang nomor urutnya.** Unique `quotation_hd_id + sequence` ikut menghitung baris soft delete, jadi kode memulihkan baris lama, bukan membuat baris baru.
- **Jangan menjumlahkan persentase termin sebagai float.** Pakai `TermPercentage`, supaya 11 × 8,33 + 8,37 tepat 100.
- **PDF dan tombol Kirim memakai pemeriksaan kesiapan yang sama.** Ubah syaratnya di `QuotationReadinessService`, bukan di halaman.

## 7. Test

| Spec di `tests/e2e/` | Cakupan |
| --- | --- |
| `flows/umum/quotation-to-so.spec.ts` | Ambang ganda, penolakan, revisi lalu setuju |
| `flows/konsultan/alur-negatif.spec.ts` | Quotation belum lengkap (BR-01), terkunci setelah dikirim (BR-11) |
| `resources/ms-term.spec.ts` | Template termin dan Pakai Template |

Belum ditemukan spec khusus untuk perhitungan PPN `include` dan `exclude`.

## 8. Belum ada

- Tanggal berlaku quotation.
