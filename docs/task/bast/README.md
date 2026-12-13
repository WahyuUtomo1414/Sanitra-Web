# BAST (Berita Acara Serah Terima Pekerjaan)

**Berlaku sejak:** 13 Desember 2026, menggantikan versi sederhana 16 November 2026.

**Acuan:** SRS v2.0 §3.9 dan Penawaran Tambahan SQ/2026/11/0001 no. 6–7 (sudah dibayar), serta contoh `Contoh BAST.docx` dari Sanitra · **Kedudukan SRS:** [srs.md](../../srs.md)

## 1. Ringkasan

Versi ini menggabungkan dua hal:

- **Dari SRS:** master butir pemeriksaan, template BAST (BAST I, BAST II, BAST Pekerjaan Konsultan), isian Ya/Tidak + catatan + foto per butir, status Draft → Lengkap → Ditandatangani, dan PDF hanya setelah butir wajib terisi.
- **Dari versi sederhana:** nama pekerjaan, periode, laporan pekerjaan, tempat, tahap project, dan format dokumen sesuai contoh Sanitra.

Ada dua jenis BAST dalam satu menu dan satu form:

| Jenis | Isi | Status awal |
| --- | --- | --- |
| **Dengan Pemeriksaan** (bawaan, sesuai SRS) | Template wajib, butir diisi Ya/Tidak | Draft sampai butir wajib terisi |
| **Langsung** (tambahan 13 Desember 2026, di luar SRS v2.0) | Tanpa template dan butir, PDF format sederhana | Langsung Lengkap |

Jenis tidak punya kolom sendiri: BAST tanpa `template_id` adalah Langsung (`TransBast::kind()`, enum `BastKind`). BAST lama otomatis terbaca Langsung. BAST Langsung perlu dicatat di Lampiran Penyesuaian UAT sebagai tambahan.

Tabel `trans_bast` tetap dipakai, jadi BAST yang sudah ada tidak berubah. Rancangan November (lima file task) masih bisa dilihat di git, commit sebelum `4104470`.

## 2. Alur

1. Admin menyusun **Template BAST** (Master Data): judul dokumen, **tipe project (wajib)**, dan daftar butir dalam bentuk tabel (urutan diubah dengan tombol panah naik/turun atau diseret, tanda wajib per baris). Satu tipe project boleh punya beberapa template.
2. Butir tidak punya menu sendiri. Di tiap baris, butir **dipilih** dari yang sudah ada, **ditambah** lewat tombol + (langsung tersimpan, kode otomatis), atau **diubah** lewat tombol pensil. Satu butir bisa dipakai di banyak template.
3. Teknis membuat BAST: pilih **jenis**, project, dan **tahap pekerjaan (wajib)**.
   - Dengan Pemeriksaan: pilih **template** (hanya template milik tipe project itu). Butir template **disalin** ke dokumen. Setelah disimpan, sistem langsung membuka halaman Ubah.
   - Langsung: tanpa template. Setelah disimpan, status langsung **Lengkap** dan sistem membuka halaman Lihat; lanjut ke langkah 7.
4. Bila diisi di lapangan, Teknis mencetak **Form Isian** (halaman Lihat BAST) atau **Form Kosong** (halaman Lihat Template): kotak Ya/Tidak dan catatan kosong untuk diisi tangan, tanpa foto.
5. Teknis mengisi jawaban **Ya/Tidak**, catatan, dan foto (bila butir mengizinkan foto) di halaman Ubah. Butir tampil sebagai **kartu** (satu kartu per butir, tombol Ya/Tidak besar) supaya nyaman diisi dari HP di lokasi; di layar lebar jawaban dan catatan berdampingan. Simpan → status dihitung ulang.
6. Bila semua butir wajib terjawab, status menjadi **Lengkap** dan PDF dapat diunduh.
7. Teknis mencetak PDF, meminta tanda tangan kedua pihak, lalu **Unggah Dokumen Bertanda Tangan** → status **Ditandatangani** dan terkunci.

## 3. Status

| Kode | Label | Keterangan |
| --- | --- | --- |
| `draft` | Draft | Masih ada butir wajib yang belum dijawab. Dapat diubah dan dihapus. |
| `complete` | Lengkap | Semua butir wajib terjawab. PDF dapat diunduh dan dokumen bertanda tangan dapat diunggah. Masih dapat diubah dan dihapus. |
| `signed` | Ditandatangani | Dokumen bertanda tangan sudah diunggah. Terkunci; PDF tetap dapat diunduh. |

Status dihitung sistem setiap kali BAST disimpan (`RecalculateBastStatusService`); bila jawaban wajib dikosongkan, status kembali ke Draft.

## 4. Tabel

| Tabel | Isi |
| --- | --- |
| `ms_bast_item` | `code` (otomatis `BI0001`), `question`, `description`, `allow_photo`, kolom master |
| `ms_bast_template` | `code` (manual, unik), `name`, `project_type_id` (wajib di form; template lama tanpa tipe tidak ditawarkan), `document_title`, `description`, kolom master |
| `ms_bast_template_dt` | `template_id`, `bast_item_id`, `sequence`, `is_required`, kolom master |
| `trans_bast` | Kolom lama + `template_id` (nullable) dan `document_title` (salinan judul template) |
| `trans_bast_dt` | `bast_id`, `bast_item_id`, `sequence`, salinan `question`, `is_required`, `allow_photo`; isian `answer` (`ya`/`tidak`), `notes`, `photo_path` |

Migration: `2026_12_13_142007_create_ms_bast_template_table` (master dan FK ke `trans_bast`/`trans_bast_dt`) dan `2026_11_15_081901_create_trans_bast_table` (`trans_bast` dan `trans_bast_dt`). Sejak 14 Des 2026 `create_trans_bast_dt_table` dan `mark_legacy_draft_bast_complete` dilebur atau dihapus; lihat [migration-squash.md](../../teknis/migration-squash.md).

## 5. Aturan

| Kode | Aturan |
| --- | --- |
| B-01 | BAST tidak dapat dibuat untuk project yang Dibatalkan atau project Support Service. |
| B-02 | Tahap pekerjaan wajib dipilih, harus milik project itu, dan merupakan tahap besar (bukan sub-pekerjaan). |
| B-03 | Klien selalu diambil dari project. |
| B-04 | Pihak yang menyerahkan harus karyawan aktif. |
| B-05 | Periode selesai tidak boleh sebelum periode mulai. |
| B-06 | Template wajib dipilih untuk BAST Dengan Pemeriksaan. Template harus aktif, punya butir, dan bertipe sama dengan project. BAST Langsung tidak memakai template. |
| B-07 | Butir template disalin ke dokumen; perubahan template sesudahnya tidak mengubah BAST yang sudah ada. |
| B-08 | Satu butir hanya sekali dalam satu template. Butir nonaktif tidak dapat dipilih pada template. |
| B-09 | Foto hanya disimpan untuk butir yang mengizinkan foto, di folder `documents/bast/{id}/items`. |
| B-10 | PDF dan unggah dokumen bertanda tangan hanya saat Lengkap (PDF juga saat Ditandatangani). Form Isian dapat dicetak kapan saja sebelum Ditandatangani. |
| B-11 | BAST dapat diubah dan dihapus selama belum Ditandatangani. |
| B-12 | Satu project boleh memiliki banyak BAST. BAST **tidak** mengubah status project, termin, atau Sales Order. |
| B-13 | Master butir dan template yang sudah dipakai tidak dapat dihapus. |
| B-14 | BAST Langsung tidak punya butir, jadi langsung Lengkap saat disimpan dan tidak punya Cetak Form Isian. Jenis tidak dapat diubah setelah BAST dibuat. |

**BAST lama** (dibuat sebelum 13 Desember 2026) tidak punya template dan butir, jadi terbaca sebagai jenis Langsung. Migration `mark_legacy_draft_bast_complete` mengubah yang masih Draft menjadi Lengkap, jadi tetap dapat dicetak dan diunggah seperti sebelumnya.

## 6. Kode

| Bagian | Lokasi |
| --- | --- |
| Model | `MsBastItem`, `MsBastTemplate` (`details()`, scope `usableFor`), `MsBastTemplateDt`, `TransBast` (`template()`, `items()`), `TransBastDt` |
| Enum | `Status\BastStatus` (Draft, Complete, Signed), `BastAnswer`, `BastKind` (Inspection = Dengan Pemeriksaan, Direct = Langsung), `AutoCodePrefix::MsBastItem = 'BI'` |
| Service | `app/Services/Bast`: `CreateBastService`, `UpdateBastService` (data + isian butir), `RecalculateBastStatusService`, `UploadSignedBastService`, `DeleteBastService`, `BastPdfDataService`, aturan bersama `BastDocument` |
| Resource | `MsBastTemplates` (slug `bast-templates`, butir dibuat/diubah dari form ini), `TransBasts` (slug `basts`). Butir tidak punya resource. |
| PDF | `resources/views/pdf/bast.blade.php`: judul dari template, tabel butir (No, Butir, kotak Ya, kotak Tidak, Catatan). Mode form isian (`$blank`) untuk form dari BAST dan form kosong dari template. Foto tidak dicetak. |
| Seeder | `BastSeeder` (7 butir, 3 template contoh: BAST I dan BAST II untuk Konstruksi, BAST Pekerjaan Konsultan untuk Konsultan), dipanggil `SanitraMasterSeeder`. Template contoh yang belum bertipe diisi tipenya saat seeder dijalankan ulang. |

## 7. Izin

| Izin | super_admin | Admin | Teknis | PPIC, Marketing, Finance |
| --- | --- | --- | --- | --- |
| `MsBastTemplate`: ViewAny, View | ✓ | ✓ | ✓ | – |
| `MsBastTemplate`: Create, Update, Delete, Restore (termasuk menambah/mengubah butir) | ✓ | ✓ | – | – |
| `TransBast`: ViewAny, View | ✓ | – | ✓ | ✓ |
| `TransBast`: Create, Update, Delete, `UploadSigned` | ✓ | – | ✓ | – |

Mengisi butir memakai izin `Update:TransBast`.

## 8. Perintah setelah deploy (dijalankan pemilik project)

```sh
php artisan migrate
php artisan db:seed --class=StatusSeeder
php artisan db:seed --class=RoleSeeder
```

Butir dan template contoh (`BastSeeder`) butuh pengguna login karena kolom audit. Pilihan: isi lewat menu Master Data, atau jalankan lewat tinker dengan `Auth::setUser(...)` lalu `app(\Database\Seeders\BastSeeder::class)->run()`.

## 9. Belum dikerjakan

- E2E foto butir belum diuji (template contoh Konsultan dan BAST I tidak dipakai dengan unggah foto di spec). Real case (`flows/real-case`, config sendiri) sudah disesuaikan tetapi belum dijalankan ulang.

## 10. E2E (lulus 13 Desember 2026, SQLite sementara)

| Spec | Isi |
| --- | --- |
| `flows/umum/bast-template.spec.ts` | Tipe project wajib, butir lama/baru lewat +, ubah lewat pensil, butir ganda ditolak, wajib per butir, urutan naik/turun, cetak form kosong, template tanpa butir ditolak, Teknis hanya lihat dan cetak |
| `flows/konsultan/bast.spec.ts` | Template sesuai tipe, tahap dan template wajib, Draft tanpa PDF tapi bisa cetak form isian, sebagian butir → Draft, semua butir (Ya/Tidak) → Lengkap, PDF, unggah → Ditandatangani dan terkunci. BAST Langsung: template tersembunyi, tahap wajib, langsung Lengkap, badge jenis di daftar, PDF, unggah, terkunci. Layar HP 375 px: kartu butir, pertanyaan utuh, tanpa geser ke samping |
| `flows/konsultan/bast-negatif.spec.ts` | B-01, B-02, B-05, B-06 s/d B-10, B-13, akses role |
| `flows/konstruksi/bast.spec.ts` | Tahap level 1, template BAST I/II saja, butir tidak wajib boleh kosong, progres tahap tidak berubah |
| `resources/transaksi-smoke.spec.ts` | Daftar BAST ikut smoke transaksi |

Catatan lain:

- BAST untuk kontrak Support Service tetap di luar ruang lingkup (Penawaran Tambahan 2).
