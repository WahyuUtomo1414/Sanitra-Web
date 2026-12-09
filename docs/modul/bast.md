# BAST (Berita Acara Serah Terima)

> **Dicek ke kode:** 9 Desember 2026, commit `d86196c`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

BAST adalah dokumen serah terima pekerjaan untuk project Konsultan dan Konstruksi. Teknis mengisi form, mencetak PDF, meminta tanda tangan, lalu mengunggah hasilnya. Setelah itu BAST terkunci.

BAST **tidak** mengubah progres, status project, termin, atau Sales Order. Support Service tidak memakai BAST; bukti kerjanya Laporan Pemeliharaan.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Teknis | Membuat BAST dari menu BAST atau tombol di halaman project | Draft bernomor `BAST/YY/MM/0001`. Nama pekerjaan dan periode terisi dari project |
| 2 | Teknis | Memilih tahap bila serah terima hanya untuk satu tahap | Nama dan periode mengikuti tahap |
| 3 | Teknis | Mengunduh PDF dan meminta tanda tangan di luar aplikasi | – |
| 4 | Teknis | Mengunggah dokumen bertanda tangan | Ditandatangani dan terkunci |

## 3. Status

| Dari | Ke | Pemicu |
| --- | --- | --- |
| – | `draft` Draft | BAST dibuat |
| Draft | `signed` Ditandatangani | `UploadSignedBastService` |

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| B-01 | Tidak untuk project Dibatalkan. Berjalan, Terkendala, dan Selesai boleh. | `CreateBastService` |
| B-02 | Tahap harus milik project itu. Form hanya menawarkan tahap level 1. | `CreateBastService`, `TransBastForm` |
| B-03 | Klien selalu dari project. | `CreateBastService` |
| B-04 | Pihak yang menyerahkan harus karyawan aktif. | `BastDocument` |
| B-05 | Periode selesai tidak boleh sebelum periode mulai. | `BastDocument` |
| B-06 | Ubah dan hapus hanya saat Draft. | `UpdateBastService`, `DeleteBastService`, `TransBastResource` |
| B-07 | Dokumen bertanda tangan hanya diunggah saat Draft. | `UploadSignedBastService` |
| B-08 | PDF bisa diunduh di semua status. | `ViewTransBast` |
| B-09 | Satu project boleh punya banyak BAST. | – |
| B-10 | BAST tidak mengubah data lain. | – |

Selain itu, tanggal BAST tidak boleh sebelum tanggal project, dan project Support Service ditolak.

Rancangan awal memakai master butir dan template seperti di SRS. Sanitra memilih format dokumennya sendiri yang lebih sederhana, jadi sekarang hanya ada satu tabel. Riwayatnya ada di [task/bast/README.md](../task/bast/README.md).

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/Bast/` |
| Model dan tabel | `TransBast`, `trans_bast`; project dirujuk lewat `ref_type` dan `ref_id` |
| Halaman | `app/Filament/Resources/TransBasts/`, slug `basts`; tab BAST di project |
| PDF | `resources/views/pdf/bast.blade.php` |
| File bertanda tangan | Disk `local`, `documents/bast/<id>`. PDF, JPG, atau PNG, maksimal 10 MB |

| Izin `:TransBast` | Role selain Super Admin |
| --- | --- |
| `Create`, `Update`, `Delete`, `UploadSigned` | Teknis |
| `ViewAny`, `View` | Teknis, PPIC, Marketing, Finance |

Teknis hanya melihat BAST project perusahaannya.

## 6. Jebakan

- **Nama tahap BAST berpengaruh di Konstruksi.** Tombol Buat BAST disembunyikan setelah project Selesai dan tahap bernama `BAST I` dan `BAST II` sudah punya dokumen. Mengganti nama tahap mematikan pengecekan ini.
- **Aksi di tabel harus mengikuti status.** Tombol Ubah pernah tampil untuk BAST Ditandatangani (`a79481d`).

## 7. Test

| Spec di `tests/e2e/flows/` | Cakupan |
| --- | --- |
| `konsultan/bast.spec.ts` | Buat, cetak, unggah, terkunci |
| `konsultan/bast-negatif.spec.ts` | B-01, B-02, B-05 sampai B-10, akses role |
| `konstruksi/bast.spec.ts` | BAST I dan II |

Belum tercakup: B-03 dan B-04 di tingkat service, karena form tidak memungkinkan isian yang salah.

## 8. Belum ada

- **BAST untuk kontrak Support Service.** Sementara tidak dipakai (keputusan 6 Desember 2026).
- **Master butir, template, dan isian Ya/Tidak.** Disebut di Penawaran Tambahan no. 6–7 dan diganti format sederhana. Konfirmasi tertulis dari pelanggan belum tercatat ([selisih.md](../diagram/selisih.md) E-18).
