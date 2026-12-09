# BAST (Berita Acara Serah Terima Pekerjaan)

**Berlaku sejak:** 16 November 2026. Dokumen ini menggantikan seluruh rancangan BAST sebelumnya (butir, template, dan lima file task `01`–`05`), yang sudah dihapus dari kode dan database.

**Acuan:** contoh `Contoh BAST.docx` dari Sanitra · **Kedudukan SRS:** [srs.md](../../srs.md) · **Printout:** [implementation/printout-pdf.md](../../riwayat/implementation/printout-pdf.md)

## 1. Kenapa dirombak

Rancangan awal mengikuti SRS: master butir pertanyaan, template per tipe project, dan jawaban Ya/Tidak per butir. Contoh dokumen dari Sanitra ternyata hanya berisi satu kalimat pembuka, tiga isian (nama, periode, dan laporan pekerjaan), dan dua tanda tangan. Sanitra memilih mengikuti dokumen itu. Jadi BAST sekarang satu tabel dan satu form.

## 2. Alur

1. Teknis membuka menu **BAST → Buat**, atau tombol **Buat BAST** di halaman project (membuka form yang sama dengan project terisi).
2. Pilih project. Nama pekerjaan dan periode terisi dari project. Bila **Tahap Project** dipilih, keduanya mengikuti tahap itu.
3. Isi laporan pekerjaan, pihak yang menyerahkan, dan penerima. Simpan → status **Draft**.
4. **Download PDF**, cetak, tanda tangani kedua pihak.
5. **Unggah Dokumen Bertanda Tangan** → status **Ditandatangani**. Setelah itu BAST tidak dapat diubah atau dihapus.

Tab **BAST** di halaman project hanya menampilkan daftar; tidak ada tombol buat di sana.

## 3. Status

| Kode | Label | Keterangan |
| --- | --- | --- |
| `draft` | Draft | Dapat diubah, dicetak, dan dihapus. |
| `signed` | Ditandatangani | Dokumen bertanda tangan sudah diunggah. Terkunci; PDF tetap dapat diunduh. |

Status `complete` (Lengkap) dari rancangan lama tidak dipakai lagi dan dinonaktifkan oleh `StatusSeeder`.

## 4. Tabel `trans_bast`

Satu tabel, tanpa header-detail. Migration: `2026_11_15_081901_create_trans_bast_table`.

| Kolom | Isi | Di dokumen |
| --- | --- | --- |
| `code` | Otomatis, `BAST/YY/MM/0001` | Nomor |
| `transaction_date` | Tanggal BAST | "Pada hari …, tanggal …" dan tanggal tanda tangan |
| `ref_type`, `ref_id` | Rujukan polymorphic; sekarang hanya `project` | – |
| `project_dt_id` | Tahap project, opsional | – |
| `client_id` | Disalin dari project | Pihak yang menerima |
| `work_name` | Nama pekerjaan | Nama Pekerjaan |
| `period_start`, `period_end` | Periode, opsional | Periode Pekerjaan |
| `work_report` | Teks bebas | Laporan Pekerjaan |
| `place` | Bawaan "Tangerang Selatan" | Tempat tanda tangan |
| `handover_by` | Karyawan aktif | Nama dan jabatan pihak yang menyerahkan |
| `receiver_name`, `receiver_position` | Penerima dari klien | Nama dan jabatan penerima |
| `signed_file_path` | Berkas bertanda tangan di disk `local` | – |
| `notes` | Catatan internal, tidak dicetak | – |
| `status_id` + kolom audit | – | – |

## 5. Aturan

| Kode | Aturan |
| --- | --- |
| B-01 | BAST tidak dapat dibuat untuk project yang Dibatalkan. Project Berjalan, Terkendala, dan Selesai boleh. |
| B-02 | Tahap yang dipilih harus milik project itu. |
| B-03 | Klien selalu diambil dari project; tidak dapat diisi manual. |
| B-04 | Pihak yang menyerahkan harus karyawan aktif. |
| B-05 | Periode selesai tidak boleh sebelum periode mulai. |
| B-06 | BAST hanya dapat diubah dan dihapus saat Draft. |
| B-07 | Dokumen bertanda tangan hanya dapat diunggah saat Draft; setelah itu status Ditandatangani. |
| B-08 | PDF dapat diunduh di semua status. |
| B-09 | Satu project boleh memiliki banyak BAST (misalnya per tahap). |
| B-10 | BAST **tidak** mengubah status project, termin, atau Sales Order. |

## 6. Kode

| Bagian | Lokasi |
| --- | --- |
| Model | `App\Models\TransBast` (relasi `reference`, `stage`, `client`, `handoverBy`, `status`); `TransProjectHd::basts()` |
| Enum | `Status\BastStatus` (Draft, Signed); `AutoCodePrefix::TransBast = 'BAST'` |
| Service | `app/Services/Bast`: `CreateBastService`, `UpdateBastService`, `UploadSignedBastService`, `DeleteBastService`, `BastPdfDataService`, dan aturan bersama `BastDocument` |
| Resource | `app/Filament/Resources/TransBasts`, slug `basts`, grup navigasi Project |
| Tab di project | `TransProjectHds/RelationManagers/BastsRelationManager` (daftar saja) |
| PDF | `resources/views/pdf/bast.blade.php` |
| Policy | `App\Policies\TransBastPolicy` |
| Spec E2E | `tests/e2e/flows/bast.spec.ts` (lulus di project Teknis, 18 dan 21 November) |

## 7. Izin

| Izin | super_admin | Teknis | PPIC | Marketing | Finance |
| --- | --- | --- | --- | --- | --- |
| `ViewAny`, `View` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `Create`, `Update`, `Delete` | ✓ | ✓ | – | – | – |
| `UploadSigned:TransBast` | ✓ | ✓ | – | – | – |

Semua izin memakai subjek `TransBast`. Izin lama (`TransBastHd`, `MsBastItem`, `MsBastTemplate`) sudah dihapus dari database.

## 8. Yang dihapus

- Tabel: `ms_bast_item`, `ms_bast_template`, `ms_bast_template_dt`, `trans_bast_hd`, `trans_bast_dt` (semuanya kosong saat dihapus) beserta lima file migration-nya.
- Model, factory, dan policy untuk kelima tabel itu.
- Resource Filament **Butir BAST** dan **Template BAST**, serta relation manager butir.
- Service `FillBastItemService`, `RecalculateBastStatusService`, `UpdateBastHeaderService`.
- Enum `BastAnswer`, `AutoCodePrefix::MsBastItem`, dan `BastSeeder`.
- Spec E2E `ms-bast-item`, `ms-bast-template`, `trans-bast-hd`.

## 9. Perintah setelah perubahan ini (dijalankan pemilik project)

Sudah dijalankan 21 November 2026. Disimpan sebagai acuan bila database disiapkan ulang.

```sh
php artisan migrate
php artisan db:seed --class=StatusSeeder
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
php artisan db:seed --class=RoleSeeder
```

## 10. Belum dikerjakan

- BAST untuk kontrak Support Service dan laporan harian Support Service.
- E2E (22 November 2026): `flows/konsultan/bast.spec.ts` (alur positif) dan `flows/konsultan/bast-negatif.spec.ts` mencakup B-01, B-02, B-05, B-06, B-07, B-08, B-09, B-10, serta akses Marketing/Finance. Belum diuji E2E: B-03 dan B-04 di level service (form tidak memungkinkan klien manual atau karyawan nonaktif), serta guard service B-01/B-02 lewat request yang dimanipulasi (yang teruji adalah pencegahan di UI dan penolakan simpan lewat URL `?project=`).
- Bug ditemukan E2E 22 November 2026 dan sudah diperbaiki: tombol Ubah di daftar BAST tampil untuk BAST Ditandatangani (`TransBastsTable` kini memakai `TransBastResource::canEdit`).
