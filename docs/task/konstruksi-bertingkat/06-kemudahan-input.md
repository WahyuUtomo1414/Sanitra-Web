# 06 — Kemudahan Input Planning

Dikerjakan 29 November 2026 atas permintaan pemilik project ("kerjakan semuanya"). Cakupan terhadap kontrak Penawaran Tambahan tetap perlu dikonfirmasi ke klien.

## 6.1 Grid seret (Gantt yang bisa diubah)

![Mockup grid seret di halaman Planning](mockup/06-planning-grid-seret.png)

- Hanya di halaman Planning berstatus Draft.
- Judul timeline 3 baris: **bulan**, **minggu** (M1, M2, … sama dengan pembagian minggu Kurva S), dan **tanggal per hari** (hari Minggu ditandai merah). Pilihan skala: Hari (bawaan), Minggu, Bulan; tombol "Ke hari ini".
- Kolom kiri menempel: No, Tahap, Bobot, **Mulai**, **Selesai**. Tanggal daun bisa diketik langsung di kolom itu; tanggal tahap induk abu-abu (otomatis).
- Timeline digulir ke kanan; label durasi ("19 hari") di dalam bar.
- Seret bar daun = geser mulai dan selesai bersamaan; tarik ujung bar = ubah durasi. Satuan geser **hari**.
- Baris bawah: **Σ Rencana per minggu (%)** dan **Σ Rencana kumulatif (%)**, sama dengan tabel Kurva S, langsung berubah saat bar digeser.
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

## Hasil (29 November 2026)

**6.1 Grid.** Section **Jadwal (Gantt)** di halaman Planning memakai komponen Gantt paket 05 dengan kolom Mulai/Selesai. Pada Draft: tanggal daun bisa diketik (`updateStageDates`), bar daun bisa diseret atau ditarik ujung kanannya (`moveStage`, Alpine `ganttDrag`), lalu disimpan lewat `SaveProjectPlanningService::saveStage()`. Baris Σ per minggu dan kumulatif dihitung ulang setelah bar dilepas (bukan saat diseret). Planning Final: mode baca.

**6.2 Revisi.** Migration `2026_11_29_175030_add_revision_columns_to_project_planning_tables` (`trans_project_planning_hd.revision_reason`, `trans_project_planning_dt.revised_from_id`). Tombol **Buat Revisi** (planning Final, project berjalan, alasan wajib) → `CreatePlanningRevisionService` menyalin ke versi + 1 Draft. Finalisasi revisi (`FinalizeProjectPlanningService::syncRevision`) menyesuaikan tahap pelaksanaan: baris cocok diperbarui (status centang, tanggal selesai, kunci invoice tetap), baris baru ditambah, baris hilang dihapus; ditolak bila menghapus baris selesai/ditagih atau mengubah bobot tahap yang sudah ditagih. Hapus baris seperti itu di Draft revisi juga ditolak. `TransProjectHd::finalPlanning()` (final terbaru) dipakai Kurva S; `baselinePlanning()` (versi 1) digambar sebagai garis **Rencana awal (v1)** bila ada revisi final.

**6.3 Excel.** Menu **Excel & Salin** → **Unduh Excel** (`ProjectPlanningExport`) dan **Import Excel** (`ImportProjectPlanningService`): Periksa file → modal pratinjau (baris error ditandai, Simpan hanya bila valid) → ganti isi planning Draft dalam satu transaksi. Pada revisi, baris dengan induk dan nama sama tetap terhubung ke versi sebelumnya. Tidak memakai `sys_import_log` (import planning bukan import master data).

**6.4 Salin.** **Salin dari Project Lain** (`CopyProjectPlanningService`): project bertipe sama yang punya planning; memakai planning final terbaru sumber (atau Draft bila belum final); tanggal digeser selisih tanggal mulai lalu dipotong ke periode project.

Diuji di tinker (transaksi di-rollback): salin dari PRO/26/11/0004 ke salinan project berperiode Feb–Mei 2027 (tanggal bergeser +122 hari), unduh lalu parse ulang tanpa error, file salah memunculkan error per baris dan total bobot, file benar mengganti isi planning bertingkat. Revisi belum diuji karena migration kolom revisi belum dijalankan.
