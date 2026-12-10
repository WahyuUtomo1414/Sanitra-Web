# Invoice dan Pembayaran

> **Dicek ke kode:** 9 Desember 2026, commit `9b01601`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Finance membuat invoice dari termin yang Siap Ditagih. Satu invoice bisa memuat beberapa termin dari Sales Order yang sama. Pembayaran selalu penuh: satu pembayaran terkonfirmasi melunasi satu invoice beserta semua terminnya.

Membuat invoice juga mengunci tahap project yang sudah selesai, supaya dasar tagihan tidak berubah.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Finance | Di halaman Sales Order, **Buat Invoice**: pilih termin, tanggal, jatuh tempo, rekening | Invoice Belum Dibayar, termin Sudah Ditagih, tahap selesai terkunci |
| 2 | Finance | Mengunduh PDF dan mengirimnya ke klien di luar aplikasi | – |
| 3 | Finance | Mencatat pembayaran dan mengunggah bukti bila ada | Pembayaran Menunggu Verifikasi |
| 4 | Finance | Mengonfirmasi | Pembayaran Terkonfirmasi, invoice dan termin Lunas, penyelesaian SO diperiksa |
| 4b | Finance | Atau menolak dengan alasan | Pembayaran Ditolak, invoice tetap Belum Dibayar, pembayaran baru bisa dicatat |

**Batalkan invoice.** Invoice Belum Dibayar bisa dibatalkan dengan alasan. Pembayaran yang masih Menunggu Verifikasi harus ditolak dulu.

**Pengingat.** Setiap pukul 07:00 Finance menerima satu email berisi semua invoice Belum Dibayar yang jatuh tempo dalam 3 hari atau sudah lewat. Email berulang tiap hari sampai invoice lunas atau dibatalkan.

## 3. Status

| Objek | Dari | Ke | Pemicu |
| --- | --- | --- | --- |
| Invoice | – | `unpaid` Belum Dibayar | Invoice dibuat |
| Invoice | Belum Dibayar | `paid` Lunas | Pembayaran dikonfirmasi |
| Invoice | Belum Dibayar | `void` Dibatalkan | `VoidInvoiceService` |
| Pembayaran | – | `pending` Menunggu Verifikasi | Pembayaran dicatat |
| Pembayaran | Menunggu Verifikasi | `confirmed` Terkonfirmasi | `ConfirmPaymentService` |
| Pembayaran | Menunggu Verifikasi | `rejected` Ditolak | `RejectPaymentService` |

Lewat jatuh tempo bukan status. Nilainya dihitung saat ditampilkan (`TransSalesInvoiceHd::isOverdue()`).

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| BR-05 | Saat invoice dibuat, semua tahap project yang Selesai terkunci (`editable = false`). | `CreateInvoiceFromTermsService` |
| BR-06 | Setelah ada termin yang ditagih, struktur dan bobot tahap tidak bisa diubah. Pengecualian Konstruksi lewat revisi planning ada di [konstruksi.md](konstruksi.md). | `ManageProjectStagesService` |
| BR-09 | Pembatalan mengembalikan termin ke Siap Ditagih. Kunci tahap dibuka hanya bila project tidak punya invoice aktif lain. | `VoidInvoiceService` |
| BR-11 | Invoice hanya bisa diubah selama Belum Dibayar dan belum pernah punya pembayaran, termasuk yang Ditolak. Yang bisa diubah: tanggal, jatuh tempo, rekening, catatan. | `TransSalesInvoiceHdResource`, `EditTransSalesInvoiceHd` |

Aturan yang tidak punya kode lama:

- Invoice hanya untuk SO Berjalan, dan semua termin harus Siap Ditagih serta milik SO itu.
- Tanggal invoice tidak boleh sebelum tanggal project, atau tanggal SO bila project belum ada. Tanggal pembayaran tidak boleh sebelum tanggal invoice (`TransactionDateRule`).
- Nominal pembayaran harus sama persis dengan total invoice. Tidak ada cicilan.
- Satu invoice hanya boleh punya satu pembayaran yang Menunggu Verifikasi atau Terkonfirmasi.
- Project Terkendala tidak menghalangi pembuatan invoice (K-18).
- Pembayaran tidak bisa diubah atau dihapus. Alasan penolakan dan pembatalan ditambahkan ke kolom catatan.

### Pembagian PPN

Nominal termin sudah mencakup PPN, jadi invoice tidak menambah PPN lagi. PPN Sales Order dibagi menurut porsi nilai invoice, dan **invoice terakhir menerima sisa PPN** supaya jumlah semua invoice sama dengan SO. Subtotal invoice = total − PPN.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/Invoice/`, `app/Services/Payment/`, `app/Services/Shared/TransactionDateRule.php` |
| Model | `TransSalesInvoiceHd`, `TransSalesInvoiceDt`, `TransSalesPayment` |
| Enum | `Status/InvoiceStatus`, `Status/PaymentStatus`, `PaymentMethod` (Tunai, Transfer, Giro) |
| Buat invoice | `app/Filament/Resources/TransSalesOrderHds/Pages/CreateOrderInvoice.php` |
| Invoice dan pembayaran | `app/Filament/Resources/TransSalesInvoiceHds/`, `app/Filament/Resources/TransSalesPayments/` |
| PDF invoice dan kwitansi | `InvoicePdfDataService`, `ReceiptPdfDataService` |
| Perintah terjadwal | `invoice:due-reminders` 07:00 |
| Nomor | `INV/YY/MM/0001`, `PAY/YY/MM/0001` |

Semua izin `TransSalesInvoiceHd` (`ViewAny`, `View`, `Create`, `Update`, `Void`) dan `TransSalesPayment` (`ViewAny`, `View`, `Create`, `Confirm`, `Reject`) hanya dimiliki Finance dan Super Admin. Pencatat dan pengonfirmasi pembayaran boleh orang yang sama.

Bukti pembayaran opsional: JPG, PNG, atau PDF, maksimal 5 MB, di disk `local` (privat) folder `payments/proof`. File hanya bisa dibuka lewat tautan sementara 5 menit dari halaman Pembayaran.

## 6. Jebakan

- **Urutan kunci baris.** Konfirmasi dan pembatalan mengunci SO dulu, baru invoice. Ikuti urutan ini di service baru supaya tidak terjadi deadlock.
- **Pembatalan selalu mengembalikan termin ke Siap Ditagih**, walau progres sekarang di bawah ambang.
- **Gambar privat lewat `/berkas?path=...`**, bukan `/storage/...`. CDN Hostinger mengubah alamat berakhiran `.png`, `.jpg`, dan `.jpeg`, sehingga gambar menjadi 404 di staging walau lolos di laptop. Berlaku untuk semua file di disk `local`.
- **Batas tanggal pembayaran pernah salah acuan**, yaitu ke tanggal SO, bukan invoice (`216d462`).

## 7. Test

| Spec di `tests/e2e/flows/` | Cakupan |
| --- | --- |
| `konsultan/alur-positif.spec.ts` | Dua termin dalam satu invoice |
| `konsultan/alur-project.spec.ts` | Invoice, pembayaran, pembatalan, kunci tahap |
| `konsultan/alur-negatif.spec.ts` | Pembayaran ditolak, invoice saat project Terkendala |
| `konsultan/bukti-pembayaran.spec.ts` | Bukti tampil untuk Finance, tertutup tanpa tautan sementara |
| `umum/invoice-due-date-presets.spec.ts` | Pilihan cepat jatuh tempo |
| `support-service/periode-tagihan.spec.ts` | Tagihan bulanan |

Belum tercakup E2E: email pengingat jatuh tempo.

## 8. Belum ada

- Pembayaran sebagian.
- Pengiriman invoice ke klien dari aplikasi.
- Log monitoring project saat invoice dibatalkan. Perubahannya hanya ada di Activity Log.
