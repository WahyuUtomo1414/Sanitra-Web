# Task — BAST (Berita Acara Serah Terima)

**Acuan:** SRS v2.0 bagian 3.9 dan ERD bagian 4 · **Aturan umum:** [task/README.md](../README.md) · **Kedudukan SRS:** [srs.md](../../srs.md)

**Prasyarat:** paket [konsultan/](../konsultan/README.md) sudah selesai (resource dan model `TransProjectHd` sudah ada).

Modul BAST membuat dokumen serah terima dari sistem: isi disusun dari template, diisi di sistem, dicetak ke PDF, lalu dokumen bertanda tangan diunggah. Modul ini dipakai lintas tipe project, karena itu berdiri sebagai paket sendiri.

| No | File | Isi |
| --- | --- | --- |
| 1 | [01-model-migration.md](01-model-migration.md) | Lima tabel, model, enum, seeder |
| 2 | [02-service-flow.md](02-service-flow.md) | Buat BAST, isi butir, cetak PDF, unggah bertanda tangan |
| 3 | [03-filament-resource.md](03-filament-resource.md) | Tiga resource: butir, template, dokumen BAST |
| 4 | [04-permission.md](04-permission.md) | Izin per role |
| 5 | [05-testing-e2e.md](05-testing-e2e.md) | Spec E2E; menjalankannya menunggu perintah |

## 1. Alur

1. Owner menyiapkan **master butir**: pernyataan pemeriksaan yang dapat dipakai ulang, misalnya "Seluruh pekerjaan telah selesai sesuai lingkup".
2. Owner menyusun **template BAST** (misalnya BAST I, BAST II, BAST Pekerjaan Konsultan) berisi daftar butir, urutan, dan tanda wajib.
3. Teknis membuat **dokumen BAST** dengan memilih project dan template. Sistem menyalin butir template ke dokumen.
4. Teknis mengisi jawaban Ya/Tidak, catatan, dan foto per butir.
5. Setelah semua butir wajib terjawab, status menjadi **Lengkap** dan PDF dapat dicetak.
6. Setelah ditandatangani kedua pihak, file diunggah dan status menjadi **Ditandatangani**. Isian terkunci.

## 2. Status dokumen BAST

| Kode | Label | Keterangan |
| --- | --- | --- |
| `draft` | Draft | Dokumen dibuat dan butir sedang diisi. |
| `complete` | Lengkap | Semua butir wajib sudah terjawab. PDF dapat dicetak. |
| `signed` | Ditandatangani | Dokumen bertanda tangan sudah diunggah. Tidak dapat diubah. |

## 3. Aturan bisnis

| Kode | Aturan |
| --- | --- |
| B-01 | Butir nonaktif tidak dapat dipilih pada template. Template nonaktif tidak dapat dipakai untuk dokumen baru. |
| B-02 | Satu butir hanya boleh muncul sekali dalam satu template. |
| B-03 | Template dapat dibatasi untuk satu tipe project. Template tanpa tipe project berlaku untuk semua tipe. |
| B-04 | Saat dokumen dibuat, butir template **disalin** ke dokumen (teks, urutan, tanda wajib, izin foto). Perubahan template sesudahnya tidak mengubah dokumen yang sudah ada. |
| B-05 | Client dokumen diambil dari project yang dirujuk. |
| B-06 | Jawaban butir hanya Ya atau Tidak. Foto hanya dapat diunggah pada butir yang mengizinkan foto. |
| B-07 | Status dihitung sistem: Lengkap bila semua butir wajib terjawab, selain itu Draft. Status dapat kembali dari Lengkap ke Draft bila jawaban wajib dikosongkan. |
| B-08 | PDF hanya dapat dicetak saat status Lengkap atau Ditandatangani. |
| B-09 | Dokumen bertanda tangan hanya dapat diunggah saat status Lengkap. Setelah itu status Ditandatangani dan seluruh isian terkunci. |
| B-10 | BAST **tidak** mengubah status termin, project, atau Sales Order. |
| B-11 | Satu project boleh memiliki banyak dokumen BAST. |
| B-12 | Dokumen hanya dapat dihapus saat masih Draft. |

## 4. Keputusan teknis

| No | Hal | Keputusan |
| --- | --- | --- |
| 1 | Rujukan dokumen | Kolom polymorphic `ref_type` / `ref_id`. Sekarang hanya `project` (`TransProjectHd`). Kontrak Support Service ditambahkan saat modul itu dibuat. |
| 2 | Kode butir | Otomatis, awalan `BI`, format master. |
| 3 | Kode template | Diisi manual, unik. |
| 4 | Nomor BAST | Otomatis, awalan `BAST`, format transaksi (reset per bulan). |
| 5 | Foto butir | Satu foto per butir, disimpan di kolom `photo_path`. |
| 6 | Dokumen bertanda tangan | Satu file, disimpan di kolom `signed_file_path`. |
| 7 | Izin foto | Disalin ke butir dokumen (`allow_photo`), agar dokumen tidak bergantung pada perubahan master. Ini tambahan terhadap ERD SRS. |

## Di luar paket ini

- BAST untuk kontrak Support Service.
- Isi butir dan template final (disiapkan Sanitra lewat master data atau diisi manual).
- Perubahan status termin karena BAST.
