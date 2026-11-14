# Task 00 — Prasyarat Modul Sales

**Tujuan:** menghapus DP wajib dari alur sales (aturan S-01 sampai S-03 di [bisnis-type/konsultan.md §3](../../bisnis-type/konsultan.md)). Berlaku untuk semua tipe project.

**Keputusan yang dipakai:** nomor 1, 2, 3 di [bisnis-type/konsultan.md §5](../../bisnis-type/konsultan.md). Ringkasnya: threshold 0 tetap boleh tetapi tidak wajib dan tidak dibatasi satu; threshold antartermin tidak boleh sama; Sales Order `draft` dipindahkan ke `open`.

## 1. Status Sales Order

- [x] `app/Enums/Status/OrderStatus.php`: hapus case `Draft` beserta cabangnya di `label()` dan `color()`.
- [x] Buat migration data (`php artisan make:migration move_draft_sales_orders_to_open --no-interaction`): ubah `status_id` semua baris `trans_sales_order_hd` dari status `order.draft` ke `order.open`. Cari kedua id lewat `ms_status` (`type = 'order'`, `code`). Method `down()` dikosongkan.
- [x] `StatusSeeder` tidak perlu diubah: ia otomatis menonaktifkan status yang tidak ada lagi di enum saat dijalankan. Migration dan seeder **tidak dijalankan agent**.

## 2. Aturan termin di Quotation

- [ ] `app/Services/Quotation/QuotationReadinessService.php` → `missingRequirement()`: hapus blok "tepat satu termin DP dengan threshold 0%".
- [ ] Di method yang sama, tambah pemeriksaan: bila ada dua termin dengan `progress_threshold` sama, kembalikan pesan `'Threshold progress antartermin tidak boleh sama.'`.
- [ ] `app/Services/Quotation/ManageQuotationTermsService.php`: ganti validasi "Hanya satu termin DP yang diizinkan" dengan penolakan bila `progress_threshold` sama dengan termin lain di quotation yang sama (kecualikan termin yang sedang diubah). Pesan: `'Threshold progress sudah dipakai termin lain.'`. Rentang `between:0,100` tidak diubah.
- [ ] `app/Filament/Resources/TransSalesQuotationHds/RelationManagers/TermsRelationManager.php`: ganti teks bantuan "Isi 0 untuk termin DP…" menjadi `'Progress minimal agar termin dapat ditagih. Isi 0 bila ditagih saat project dimulai. Tidak boleh sama dengan termin lain.'`.
- [x] `resources/views/pdf/quotation.blade.php`: tidak diubah (label "Down Payment" untuk threshold 0 tetap dipakai).

> Validasi dan teks bantuan menunggu keputusan pemilik project. Ringkasan task membolehkan lebih dari satu termin dengan threshold 0%, sedangkan aturan keunikan untuk semua threshold juga mencakup 0%.

## 3. Pembuatan Sales Order

File: `app/Services/SalesOrder/CreateSalesOrderFromQuotationService.php`.

- [x] Hapus syarat `where('progress_threshold', 0)->count() !== 1`. Syarat total persentase 100 tetap. Sesuaikan pesan exception menjadi `'Skema termin quotation harus berjumlah 100%.'`.
- [x] Status awal Sales Order: `OrderStatus::Open`.
- [x] Semua termin diberi status `TermStatus::Pending`, termasuk yang threshold 0. Hapus pemanggilan `notifyTermReadyToBill` di service ini, dan hapus dependensinya dari constructor bila tidak dipakai lagi. Termin threshold 0 menjadi Ready to Bill saat project dibuat, lewat `CheckTermReadyToBillService` yang sudah dipanggil `CreateProjectFromSalesOrderService`.

## 4. Pembayaran dan penutupan

- [x] `app/Services/Payment/ConfirmPaymentService.php`: hapus blok `$hasDpTerm` yang mengubah Sales Order `draft` → `open`.
- [x] `app/Services/SalesOrder/CloseOrderService.php`: guard status cukup `OrderStatus::Open`; ganti pesan menjadi `'Sales Order hanya dapat ditutup saat berstatus Berjalan.'`.

## 5. Tampilan

- [x] `app/Filament/Resources/TransSalesOrderHds/Pages/ViewTransSalesOrderHd.php`: hapus `getSubheading()` ("DP lunas.").
- [x] File yang sama, sekitar baris 180: hapus `OrderStatus::Draft` dari pengecekan tombol Tutup SO.
- [x] Jalankan `grep -rnE "OrderStatus::Draft|Menunggu DP|hasPaidDownPayment|DP lunas" app resources database` dan bereskan semua hasilnya. Hasil di `CreateProjectFromSalesOrderService` ditangani di task 02.

## 6. Seeder contoh

- [x] `database/seeders/SanitraTransactionSampleSeeder.php`: seeder ini membuat alur contoh DP. Sesuaikan agar tidak memakai status Sales Order `draft`. Termin contoh boleh tetap memakai threshold 0.

## 7. Test PHPUnit lama

`tests/Feature/TransactionSchemaTest.php` dan `tests/Feature/QuotationFlowTest.php` ditulis untuk alur DP.

- [ ] Sesuaikan isinya dengan alur baru sebatas yang jelas (status awal Sales Order, tidak ada syarat DP). **Jangan dijalankan.**
- [ ] Bila sebuah test hanya menguji perilaku DP yang sudah dihapus, hapus test itu dan sebutkan di laporan.

## 8. Dokumentasi

- [ ] `docs/bisnis-flow/full-flow.md`, `quotation.md`, `sales-order-term.md`, `payment.md`: hapus atau ubah bagian yang menyebut DP wajib (BR-15, status SO `draft`, flowchart). Tambahkan di kepala tiap file bahwa acuannya sekarang SRS v2.0.
- [ ] `docs/database.md` §4.12: perbarui daftar status tipe `order`.
- [ ] `docs/srs.md` §4: ubah keterangan baris `bisnis-flow/` yang menyebut "Masih mengikuti SRS v1.3".

> Penyesuaian test lama dan dokumentasi alur ditunda sampai aturan threshold 0% diputuskan.

## Verifikasi

- `php -l` pada semua file PHP yang diubah, lalu `vendor/bin/pint --dirty --format agent`.
- `grep` di bagian 5 tidak menyisakan hasil selain yang ditangani task 02.
- Baca ulang migration data: ia hanya mengubah `status_id` Sales Order dari `draft` ke `open` dan tidak menghapus baris apa pun.

## Selesai bila

Quotation tanpa termin threshold 0 dapat dikirim dan disetujui, Sales Order langsung Berjalan, dan tidak ada lagi teks "Menunggu DP" di aplikasi.
