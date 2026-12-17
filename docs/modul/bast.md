# BAST (Berita Acara Serah Terima)

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

BAST adalah dokumen serah terima pekerjaan untuk project Konsultan dan Konstruksi. Sejak 13 Desember 2026 BAST mengikuti SRS v2.0 §3.9: master butir pemeriksaan, template per tipe project, isian Ya/Tidak per butir, dan status Draft → Lengkap → Ditandatangani. Format dokumennya tetap mengikuti contoh Sanitra (nama pekerjaan, periode, laporan pekerjaan, tempat).

Ada dua jenis dalam satu menu dan satu form:

| Jenis | Isi | Status setelah disimpan |
| --- | --- | --- |
| **Dengan Pemeriksaan** (bawaan, sesuai SRS) | Template wajib; butir disalin dan diisi Ya/Tidak, catatan, foto | Draft sampai semua butir wajib terjawab |
| **Langsung** (tambahan 13 Desember 2026, di luar SRS v2.0) | Tanpa template dan butir, PDF format sederhana | Langsung Lengkap |

Jenis tidak punya kolom sendiri: BAST tanpa `template_id` adalah Langsung (`TransBast::kind()`, enum `BastKind`). BAST yang dibuat sebelum 13 Desember terbaca Langsung.

BAST **tidak** mengubah progres, status project, termin, atau Sales Order. Support Service tidak memakai BAST; bukti kerjanya Laporan Pemeliharaan. Rancangan lengkap: [task/bast/README.md](../task/bast/README.md).

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Admin | Menyusun **Template BAST** di Master Data: judul dokumen, tipe project (wajib), butir dalam tabel (pilih butir lama, tambah lewat +, ubah teks lewat pensil yang berlaku di semua template, urutan naik/turun, tanda Wajib dan Foto per template) | Template siap dipakai tipe project itu |
| 2 | Teknis | Membuat BAST dari menu BAST atau tombol di project: pilih jenis, project, dan tahap (wajib). Nama Pekerjaan dan periode terisi dari tahap; isian yang sudah diketik tidak ditimpa saat tahap diganti | Nomor `BAST/YY/MM/0001` |
| 3a | Teknis | Dengan Pemeriksaan: pilih template, butir disalin, halaman Ubah terbuka | Draft |
| 3b | Teknis | Langsung: tanpa template | Lengkap, halaman Lihat terbuka |
| 4 | Teknis | Bila diisi di lapangan: cetak **Form Isian** (dari BAST) atau **Form Kosong** (dari template) | Kertas untuk diisi tangan |
| 5 | Teknis | Mengisi Ya/Tidak, catatan, dan foto per butir di halaman Ubah yang dibagi tiga langkah (Informasi, Butir Pemeriksaan, Para Pihak); langkah bisa diklik langsung dan Simpan ada di setiap langkah. Butir tampil sebagai kartu dengan ringkasan butir wajib terjawab, nyaman dari HP | Lengkap bila semua butir wajib terjawab |
| 6 | Teknis | Mengunduh PDF dan meminta tanda tangan di luar aplikasi | – |
| 7 | Teknis | Mengunggah dokumen bertanda tangan | Ditandatangani dan terkunci |

## 3. Status

| Dari | Ke | Pemicu |
| --- | --- | --- |
| – | `draft` Draft | BAST Dengan Pemeriksaan dibuat |
| – | `complete` Lengkap | BAST Langsung dibuat |
| Draft | `complete` Lengkap | Semua butir wajib terjawab (`RecalculateBastStatusService`, setiap simpan) |
| Lengkap | `draft` Draft | Jawaban wajib dikosongkan lagi |
| Lengkap | `signed` Ditandatangani | `UploadSignedBastService` |

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| B-01 | Tidak untuk project Dibatalkan atau Support Service. | `CreateBastService` |
| B-02 | Tahap wajib, milik project itu, dan tahap besar (bukan sub-pekerjaan). | `CreateBastService`, `TransBastForm` |
| B-03 | Klien selalu dari project. | `CreateBastService` |
| B-04 | Pihak yang menyerahkan harus karyawan aktif. | `BastDocument` |
| B-05 | Periode selesai tidak boleh sebelum periode mulai. | `BastDocument` |
| B-06 | Dengan Pemeriksaan wajib template yang aktif, punya butir, dan bertipe sama dengan project. Langsung tidak memakai template. | `CreateBastService`, `MsBastTemplate::usableFor` |
| B-07 | Butir template disalin ke dokumen; perubahan template sesudahnya tidak mengubah BAST yang ada. | `CreateBastService` |
| B-08 | Satu butir hanya sekali dalam satu template; butir nonaktif tidak bisa dipilih. | Form template |
| B-09 | Foto hanya untuk butir yang diberi tanda Foto di template (sejak 18 Desember 2026 per baris template, bukan per butir master), di `documents/bast/{id}/items`. | `UpdateBastService` |
| B-10 | PDF dan unggah bertanda tangan hanya saat Lengkap (PDF juga saat Ditandatangani). Form Isian bisa dicetak sebelum Ditandatangani. | `ViewTransBast`, `UploadSignedBastService` |
| B-11 | Ubah dan hapus selama belum Ditandatangani. | `UpdateBastService`, `DeleteBastService`, `TransBastResource` |
| B-12 | Satu project boleh punya banyak BAST; BAST tidak mengubah data lain. | – |
| B-13 | Butir dan template yang sudah dipakai tidak bisa dihapus. | Resource template |
| B-14 | BAST Langsung tidak punya butir dan Form Isian; jenis tidak bisa diubah setelah dibuat. | `CreateBastService`, `UpdateBastService` |

Selain itu, tanggal BAST tidak boleh sebelum tanggal project.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/Bast/`: `CreateBastService`, `UpdateBastService`, `RecalculateBastStatusService`, `UploadSignedBastService`, `DeleteBastService`, `BastPdfDataService`, aturan bersama `BastDocument` |
| Model dan tabel | `MsBastItem` (`ms_bast_item`, kode otomatis `BI0001`), `MsBastTemplate` + `MsBastTemplateDt`, `TransBast` (`trans_bast`, project lewat `ref_type`/`ref_id`), `TransBastDt` (`trans_bast_dt`) |
| Enum | `Status\BastStatus`, `BastAnswer`, `BastKind` |
| Halaman | `app/Filament/Resources/MsBastTemplates/` (slug `bast-templates`, butir dikelola dari form ini), `app/Filament/Resources/TransBasts/` (slug `basts`); tab BAST di project; dokumen BAST juga tampil di Portal Client |
| PDF | `resources/views/pdf/bast.blade.php`; mode form isian (`$blank`) untuk Form Isian dan Form Kosong. Foto tidak dicetak |
| Seeder | `BastSeeder`: 7 butir, template BAST I dan BAST II (Konstruksi), BAST Pekerjaan Konsultan |
| File | Disk `local`: bertanda tangan di `documents/bast/<id>`, foto butir di `documents/bast/<id>/items`. PDF, JPG, atau PNG, maksimal 10 MB |

| Izin | Role selain Super Admin |
| --- | --- |
| `ViewAny`, `View` `:MsBastTemplate` | Admin, Teknis |
| `Create`, `Update`, `Delete`, `Restore` `:MsBastTemplate` | Admin |
| `Create`, `Update` (termasuk mengisi butir), `Delete`, `UploadSigned` `:TransBast` | Teknis |
| `ViewAny`, `View` `:TransBast` | Teknis, PPIC, Marketing, Finance |

Teknis hanya melihat BAST project perusahaannya.

## 6. Jebakan

- **Nama tahap BAST berpengaruh di Konstruksi.** Tombol Buat BAST disembunyikan setelah project Selesai dan tahap bernama `BAST I` dan `BAST II` sudah punya dokumen. Mengganti nama tahap mematikan pengecekan ini.
- **Template lama tanpa tipe project tidak ditawarkan.** Isi tipenya di Master Data, atau jalankan ulang `BastSeeder` untuk template contoh.
- **`BastSeeder` butuh pengguna login** karena kolom audit. Di server, isi lewat menu Master Data atau tinker dengan `Auth::setUser(...)`.

## 7. Test

| Spec di `tests/e2e/flows/` | Cakupan |
| --- | --- |
| `umum/bast-template.spec.ts` | Tipe project wajib, butir lewat + dan pensil, butir ganda ditolak, urutan, Form Kosong, Teknis hanya lihat |
| `konsultan/bast.spec.ts` | Dengan Pemeriksaan: Draft → Lengkap → Ditandatangani, Form Isian, PDF. Langsung: langsung Lengkap, badge jenis. Layar HP 375 px |
| `konsultan/bast-negatif.spec.ts` | B-01, B-02, B-05, B-06 s/d B-10, B-13, akses role |
| `konstruksi/bast.spec.ts` | Tahap level 1, template BAST I/II, butir tidak wajib boleh kosong, progres tahap tidak berubah |

Belum tercakup: unggah foto butir lewat E2E; B-03 dan B-04 di tingkat service karena form tidak memungkinkan isian salah.

## 8. Belum ada

- **BAST untuk kontrak Support Service.** Di luar ruang lingkup (keputusan 6 Desember 2026).
- **BAST Langsung perlu dicatat** di Lampiran Penyesuaian UAT sebagai tambahan di luar SRS v2.0.
