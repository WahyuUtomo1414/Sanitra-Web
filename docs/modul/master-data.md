# Master Data

> **Dicek ke kode:** 9 Desember 2026, commit `e3822b7`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Master data adalah data acuan yang dipakai transaksi: perusahaan, karyawan, klien, item, tipe project, dan lainnya. Sebagian besar dikelola Admin. Klien juga dikelola Marketing.

Master yang sudah dipakai data lain tidak bisa dihapus; nonaktifkan saja. Enam jenis master bisa diimport dari Excel.

| Master | Isi | Hal yang perlu diketahui |
| --- | --- | --- |
| Perusahaan | Penerbit dokumen | Nama legal, logo, dan alamat dipakai di PDF |
| Karyawan | Pegawai per perusahaan | Jabatan Operator dan Supervisor menentukan siapa yang bisa dipilih di kontrak layanan |
| Klien | Pelanggan, kontak, dokumen | Kontak pertama otomatis menjadi kontak utama |
| Rekening Bank | Tujuan transfer di invoice | Nomor rekening tidak boleh dobel |
| Kategori Item, Item, Unit | Jasa yang ditawarkan | Unit pertama sebuah item menjadi unit dasar |
| Tipe Project | Nama, perusahaan, alur kerja, dan tahap pekerjaan | Menentukan cara kerja project |
| Template Termin | Skema termin | Lihat [sales-order-termin.md](sales-order-termin.md) |
| Daftar Pekerjaan IPAL | Isi LKH | Lihat [support-service.md](support-service.md) |
| Status | Label status semua modul | Hanya bisa dilihat; isinya dari `StatusSeeder` |

## 2. Alur

**Menyiapkan data baru:** Perusahaan → Karyawan → Tipe Project beserta tahapnya → Unit, Kategori, dan Item → Klien → Rekening Bank → Template Termin.

**Import Excel** (Super Admin dan Admin):

1. Buka **Import Data Master** dan pilih jenisnya: Perusahaan, Karyawan, Klien, Kategori Item, Item, atau Rekening Bank.
2. Unduh template, isi, lalu hapus baris contoh.
3. Unggah file `.xlsx`. Baris yang benar disimpan; baris yang salah dilaporkan beserta nomornya.

## 3. Status

Master tidak memakai alur status. Yang ada hanya `active` (aktif atau nonaktif) dan soft delete.

## 4. Aturan bisnis

### Hapus dan ubah

- Master yang dirujuk data lain tidak bisa dihapus (`BlocksDeletingWhenReferenced`). Tabel perujuknya didaftarkan di `referencingColumns()` tiap model.
- Nama Klien, Item, Kategori Item, dan Tipe Project tidak boleh dobel di antara data yang belum dihapus.
- Kode dibuat otomatis, misalnya `CLI0001`, oleh `GenerateCodeService`.

### Perusahaan

- Perusahaan ber-ID 1 adalah perusahaan utama: harus aktif, tanpa induk, dan tidak bisa dihapus. Perusahaan lain otomatis menjadi anaknya (`MsCompanyObserver`).
- PIC harus karyawan perusahaan itu. Karyawan yang masih menjadi PIC tidak bisa dipindah ke perusahaan lain (`MsEmployeeObserver`).

### Tipe project

- **Alur kerja terkunci** setelah tipe dipakai quotation atau project, termasuk yang sudah dihapus. Tujuannya supaya project berjalan tidak berganti cara kerja (`MsProjectType::isCategoryLocked()`).
- Beberapa tipe boleh memakai alur kerja yang sama dengan daftar tahap berbeda.
- Tipe tanpa perusahaan aktif tidak muncul di quotation.
- Total bobot tahap aktif harus 100% saat project dibuat. Support Service tidak memakai tahap.
- Mengubah master tahap tidak mengubah project yang sudah ada, karena tahapnya disalin.

### Item dan unit

- Item dengan alur kerja hanya muncul di quotation beralur sama. Item tanpa alur kerja muncul di semua quotation.
- Unit dasar selalu berkonversi 1 dan tidak bisa dihapus. Unit lain minimal 1 (`ManageItemUnitsService`).

### Karyawan dan akun

- Akun yang terhubung ke karyawan nonaktif atau terhapus tidak bisa masuk, dan sesi yang terbuka ditolak pada permintaan berikutnya.
- Akun tanpa karyawan juga ditolak, kecuali Super Admin (`User::canAccessPanel()`).
- Jabatan karyawan dan role akun adalah dua hal berbeda. Jabatan dipakai memilih operator dan supervisor; role menentukan hak akses.

### Import Excel

- Maksimal 500 baris dan 5 MB per file. File yang melebihi 500 baris ditolak seluruhnya.
- Hanya sheet pertama yang dibaca. Judul kolom tidak boleh diubah.
- Import hanya menambah data baru, tidak memperbarui yang lama.
- Kesalahan sistem membatalkan seluruh file. Kesalahan isi hanya melewati baris itu.
- Setiap import dicatat di `ImportLog`, dan file unggahannya dihapus.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Halaman | `app/Filament/Resources/Ms*/`, `app/Filament/Pages/ImportMasterData.php` |
| Model | `app/Models/Ms*.php`, `ImportLog` |
| Import dan template | `app/Imports/`, `app/Exports/MasterDataTemplateExport.php`, `app/Traits/ValidatesImportRow.php` |
| Service | `ManageItemUnitsService`, `SaveClientContactService`, `GenerateCodeService` |
| Dokumen klien dan karyawan | `ms_document`, disk `local`, maksimal 10 MB |

| Izin | Role selain Super Admin |
| --- | --- |
| Kelola semua master di atas, kecuali Status | Admin |
| Kelola Klien | Admin, Marketing |
| `Access:ImportMasterData` | Admin |

Role lain hanya melihat master yang dibutuhkan pekerjaannya. Matriks lengkap ada di [hak-akses.md](../teknis/hak-akses.md).

## 6. Jebakan

- **Tabel baru yang merujuk master harus didaftarkan** di `referencingColumns()`. Tanpa itu master tetap bisa dihapus walau dipakai.
- **Nol di depan nomor telepon hilang** bila kolom Excel berformat angka. Import menolaknya dengan pesan.
- **`MsUnitImport` ada, tetapi tidak dipakai** halaman import.

## 7. Test

| Spec di `tests/e2e/` | Cakupan |
| --- | --- |
| `resources/ms-*.spec.ts` | Satu file per master |
| `flows/umum/import-master-data.spec.ts` | File salah, batas 500 baris, akses |
| `flows/umum/keamanan.spec.ts` | Akun karyawan nonaktif |

## 8. Belum ada

- Memperbarui data lama lewat import.
- Import Unit, Tipe Project, dan Template Termin.
