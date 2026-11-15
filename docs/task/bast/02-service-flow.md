# Task 02 — Service BAST

**Tujuan:** menaruh aturan B-01 sampai B-12 ([README.md §3](README.md)) di `app/Services/Bast/`.

**Konvensi:** sama dengan [konsultan/02-service-flow.md](../konsultan/02-service-flow.md) bagian "Konvensi wajib": satu method `execute()`, `DB::transaction`, guard setelah `lockForUpdate()`, `DomainException` berpesan Indonesia.

**Contoh yang ditiru:** `app/Services/SalesOrder/CreateSalesOrderFromQuotationService.php` (menyalin detail), `app/Services/Invoice/InvoicePdfDataService.php` dan `resources/views/pdf/invoice.blade.php` (PDF), `app/Services/Shared/GenerateCodeService.php` (kode otomatis).

## 1. `CreateBastService`

`execute(TransProjectHd $project, array $data): TransBastHd` — `$data`: `template_id`, `transaction_date`, `handover_by`, `receiver_name`, `receiver_position`, `notes`.

- [x] Guard: project tidak berstatus `cancelled`. Bila ya: `'BAST tidak dapat dibuat untuk project yang dibatalkan.'`.
- [x] Guard: template aktif (B-01) dan, bila punya `project_type_id`, sama dengan tipe project (B-03). Bila tidak: `'Template BAST tidak berlaku untuk tipe project ini.'`.
- [x] Guard: template punya minimal satu butir. Bila tidak: `'Template BAST belum memiliki butir.'`.
- [x] Guard: `handover_by` adalah employee aktif.
- [x] Validasi: `receiver_name` dan `receiver_position` wajib, maksimal 128 karakter.
- [x] Buat `trans_bast_hd`: kode dari `GenerateCodeService` dengan `AutoCodePrefix::TransBastHd`, `ref_type = 'project'`, `ref_id` = id project, `client_id` dari project (B-05), status `draft`.
- [x] Salin setiap butir template (urut `sequence`) ke `trans_bast_dt`: `bast_item_id`, `sequence`, `question`, `is_required`, `allow_photo` dari master butir (B-04). `answer`, `notes`, `photo_path` kosong.
- [x] Panggil `RecalculateBastStatusService` (template tanpa butir wajib langsung Lengkap).

## 2. `UpdateBastHeaderService`

`execute(TransBastHd $bast, array $data): TransBastHd` — mengubah `transaction_date`, `handover_by`, `receiver_name`, `receiver_position`, `notes`.

- [x] Guard: status bukan `signed`. Bila ya: `'BAST yang sudah ditandatangani tidak dapat diubah.'` (B-09).
- [x] Template dan project tidak dapat diganti.

## 3. `FillBastItemService`

`execute(TransBastDt $item, array $data): TransBastDt` — `$data`: `answer` (nullable), `notes` (nullable), `photo_path` (nullable).

- [x] Guard: dokumen induk bukan `signed` (B-09).
- [x] Validasi: `answer` kosong, `ya`, atau `tidak` (B-06).
- [x] Bila butir tidak mengizinkan foto, `photo_path` diabaikan dan disimpan kosong (B-06).
- [x] Simpan, lalu panggil `RecalculateBastStatusService` untuk dokumen induk.

## 4. `RecalculateBastStatusService`

`execute(TransBastHd $bast): BastStatus`

- [x] Tidak melakukan apa pun bila status `signed`.
- [x] Semua butir `is_required` punya `answer` → `complete`; selain itu `draft` (B-07).

## 5. `UploadSignedBastService`

`execute(TransBastHd $bast, string $signedFilePath): TransBastHd`

- [x] Guard: status `complete`. Bila tidak: `'Dokumen bertanda tangan hanya dapat diunggah setelah BAST lengkap.'` (B-09).
- [x] `signedFilePath` wajib.
- [x] Simpan `signed_file_path` dan ubah status menjadi `signed`.
- [x] Tidak menyentuh termin, project, atau Sales Order (B-10).

## 6. `DeleteBastService`

`execute(TransBastHd $bast): void`

- [x] Guard: status `draft`. Bila tidak: `'Hanya BAST Draft yang dapat dihapus.'` (B-12).
- [x] Soft delete dokumen dan butirnya.

## 7. PDF

- [x] `BastPdfDataService::execute(TransBastHd $bast): array` — guard status `complete` atau `signed` (B-08), dengan pesan `'PDF hanya dapat dicetak setelah BAST lengkap.'`. Mengembalikan data untuk view: company penerbit (dari project), client, project, template, butir, penyerah, penerima.
- [x] `resources/views/pdf/bast.blade.php` — tiru kop, tipografi, dan warna `resources/views/pdf/invoice.blade.php`. Isi: kop company, judul dari `document_title`, nomor dan tanggal BAST, data project dan client, tabel butir (no, pernyataan, jawaban, catatan), catatan umum, dua kolom tanda tangan (pihak yang menyerahkan dan pihak penerima dengan nama serta jabatan). Foto butir tidak dicetak.

## 8. Penjaga di model

- [x] `TransBastDt`: tolak `updating` dan `deleting` bila dokumen induk `signed`, kecuali soft delete dari `DeleteBastService` (yang hanya berlaku untuk Draft, jadi tidak pernah bertemu kondisi ini).

## 9. Master: butir dan template

Aturan master cukup dijaga di form dan database, tanpa service khusus:

- Butir dalam satu template unik (B-02): unique index di database dan validasi di form.
- Pilihan butir di form template hanya butir aktif (B-01).

Kode butir dibuat `GenerateCodeService` dengan `AutoCodePrefix::MsBastItem`. Ikuti pola di `app/Filament/Resources/MsItemCategories/Pages/CreateMsItemCategory.php`.

## Verifikasi

- `php -l` pada semua file, lalu `vendor/bin/pint --dirty --format agent`.
- Periksa dengan membaca kode bahwa tidak ada service BAST yang mengubah `trans_sales_term`, `trans_project_hd`, atau `trans_sales_order_hd`.

## Selesai bila

Alur di [README.md §1](README.md) dapat dijalankan hanya dengan memanggil service.
