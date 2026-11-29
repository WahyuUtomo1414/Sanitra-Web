# 06 — Kemudahan Input Planning

**Belum dikerjakan sebelum pemilik project memutuskan cakupannya** (pertanyaan terbuka no. 2 di README). Urutan di bawah adalah urutan yang disarankan.

## 6.1 Grid seret (Gantt yang bisa diubah)

![Mockup grid seret di halaman Planning](mockup/06-planning-grid-seret.png)

- Hanya di halaman Planning berstatus Draft.
- Seret bar daun = geser mulai dan selesai bersamaan; tarik ujung bar = ubah durasi. Satuan geser **hari** (grid minggu hanya tampilan).
- Disimpan lewat `SaveProjectPlanningService::saveStage()` (validasi periode project tetap berlaku). Bar tahap berinduk tidak bisa diseret (tanggalnya hasil anak).
- Perlu JavaScript (Alpine) di atas komponen Gantt paket 05.

## 6.2 Revisi planning (versi)

- Planning Final = baseline, tidak bisa diubah.
- Aksi **Buat revisi** (Final): menyalin planning menjadi `version` + 1 berstatus Draft, wajib isi **alasan revisi**.
- Finalisasi revisi: tahap pelaksanaan disesuaikan dengan revisi (tambah/hapus/ubah tanggal). Daun yang sudah dicentang **tidak boleh dihapus** di revisi.
- Kurva S memakai versi terbaru, dengan pilihan menampilkan garis baseline v1 untuk perbandingan.
- Perlu tabel/kolom tambahan: `trans_project_planning_hd.revision_reason`, penanda versi aktif. Rancangan detail ditulis sebelum dikerjakan.

## 6.3 Unduh dan import Excel planning

- **Unduh Excel**: planning saat ini dalam format template (kolom: No, Nama, Bobot, Mulai, Selesai, Poin, Catatan). No `1` = tahap, `1.1` = sub-pekerjaan.
- **Import Excel**: alur Upload → Validasi → Pratinjau (baris error ditandai, mis. total bobot ≠ 100, No tidak urut, sub tanpa tahap, tanggal di luar periode, selesai < mulai) → Simpan. Mengganti seluruh isi planning Draft dalam satu transaksi; tidak ada yang tersimpan bila masih ada error.
- Memakai `maatwebsite/excel` yang sudah ada (pola `App\Imports\*`, `sys_import_log`).

## 6.4 Salin planning dari project lain

- Di planning Draft: pilih project Konstruksi lain → salin tahap, sub-pekerjaan, bobot, dan poin. Tanggal digeser relatif terhadap tanggal mulai project tujuan dan dipotong ke periode project.
- Melengkapi master per jenis bangunan: jenis yang sering berulang sebaiknya dibuat sebagai tipe project tersendiri.
