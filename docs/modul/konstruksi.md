# Project Konstruksi

> **Dicek ke kode:** 9 Desember 2026, commit `d86196c`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Project Konstruksi dimulai dari **planning**. PPIC menyusun tahap, sub-pekerjaan, bobot, dan jadwal, lalu memfinalisasinya. Finalisasi membuat tahap pelaksanaan, yang kemudian dicentang Teknis atau PPIC saat selesai. Kurva S membandingkan rencana dengan realisasi per minggu.

Jadwal yang berubah di tengah jalan ditangani dengan **revisi planning**, bukan dengan menyunting tahap pelaksanaan. Aturan umum project ada di [project.md](project.md).

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | PPIC | Membuat project | Planning versi 1 Draft dari master tahap. Belum ada tahap pelaksanaan |
| 2 | PPIC | Mengisi tahap, sub-pekerjaan, bobot, dan tanggal: lewat Gantt, tabel, import Excel, atau salin dari project lain | Draft boleh belum lengkap |
| 3 | PPIC | **Finalisasi** | Planning terkunci, tahap pelaksanaan dibuat |
| 4 | Teknis atau PPIC | Mencentang pekerjaan selesai beserta tanggalnya | Progres, termin, dan Kurva S ikut berubah |
| 5 | PPIC | Bila jadwal berubah: **Buat Revisi** dengan alasan, ubah, lalu finalisasi | Tahap pelaksanaan disesuaikan; yang sudah selesai tetap selesai |
| 6 | Teknis | Membuat BAST I dan BAST II | Dokumen saja; lihat [bast.md](bast.md) |

## 3. Status

| Objek | Status | Catatan |
| --- | --- | --- |
| Planning | `draft` Draft, lalu `final` Final | Versi final lama tetap disimpan |
| Tahap pelaksanaan | `draft` Belum Dimulai atau `completed` Selesai | Dua status tahap lain hanya untuk Konsultan |

Tidak ada kolom "dicentang". Tahap dianggap tercentang bila statusnya `completed`; `checked_at` menyimpan tanggal selesai dan `checked_by` pencentangnya.

## 4. Aturan bisnis

### Planning

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| KS-01 | Perilaku mengikuti alur kerja tipe project, bukan nama tipe. | `TransProjectHd::isConstruction()` |
| KS-09 | Project baru dibuat tanpa tahap, dengan planning versi 1 Draft. | `CreateProjectPlanningService` |
| KS-10 | Isi planning hanya bisa diubah saat Draft dan project Berjalan. Tanggal yang diisi harus di dalam periode project. | `SaveProjectPlanningService` |
| KS-11 | Finalisasi butuh total bobot tahap 100%, semua baris terbawah bertanggal, urutan tanggal benar, dan semuanya di dalam periode project. | `FinalizeProjectPlanningService` |
| KS-12 | Finalisasi, pembuatan tahap, dan log berjalan dalam satu transaksi. | `FinalizeProjectPlanningService` |
| KS-13 | Planning final dan struktur tahap pelaksanaannya tidak bisa disunting langsung. | `SaveProjectPlanningService`, `ManageProjectStagesService` |
| KS-14 | **Berubah.** Dulu revisi di luar ruang lingkup. Sekarang planning bisa direvisi menjadi versi berikutnya. | `CreatePlanningRevisionService` |
| KS-15 | Sebelum planning final, progres 0. Termin berambang 0% tetap Siap Ditagih saat project dibuat. | `CreateProjectFromSalesOrderService` |

Periode project tidak bisa diubah bila ada tanggal planning yang menjadi di luar periode (`CheckPlanningPeriodService`).

### Revisi planning

- Revisi hanya dari versi terbaru yang sudah Final, dan alasannya wajib.
- Baris revisi terhubung ke baris versi sebelumnya lewat `revised_from_id`. Lewat kolom ini status selesai dan kunci invoice terbawa.
- Baris yang sudah selesai atau ditagih tidak boleh dihapus. Bobot tahap yang sudah ditagih tidak boleh diubah.
- Finalisasi ditolak bila progres turun di bawah ambang termin yang sudah Lunas, misalnya karena sub-pekerjaan baru ditambahkan ke tahap yang sudah selesai. Revisinya tetap Draft dan bisa diperbaiki.
- Kurva S memakai planning final terbaru, dan menampilkan versi 1 sebagai pembanding bila sudah ada revisi final.

### Tahap dua level

Keputusan pemilik project, 29 November 2026. Daftar lengkapnya ada di [task/konstruksi-bertingkat/README.md](../task/konstruksi-bertingkat/README.md).

| Kode | Aturan |
| --- | --- |
| K1 | Hanya Konstruksi yang bertingkat. Konsultan tetap datar. |
| K2 | Maksimal dua level: tahap (1) dan sub-pekerjaan (1.1). |
| K3 | Bobot hanya diisi di tahap. Bobot sub-pekerjaan = bobot tahap ÷ jumlah sub, dihitung saat dibaca dan tidak disimpan. |
| K4 | Tanggal tahap yang punya sub-pekerjaan dihitung dari tanggal sub-pekerjaannya. |
| K5 | Yang dicentang hanya baris terbawah. Tahap induk Selesai otomatis bila semua anaknya selesai, dan kembali bila salah satunya dibatalkan. |
| K6 | Progres untuk termin dibulatkan ke bawah (22,5 menjadi 22), supaya termin tidak terbuka terlalu cepat. |

`K1`–`K6` di tabel ini berbeda dari kode `K-01` dan seterusnya di [project.md](project.md).

### Pelaksanaan

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| KS-02 | Tahap dikelola dengan centang, bukan Ubah Status. | `UpdateProjectStageStatusService` menolak Konstruksi |
| KS-03 | Tanggal selesai bawaan hari ini, tidak boleh di masa depan atau sebelum project mulai. | `CheckConstructionStageService` |
| KS-04 | Batal centang wajib beralasan. | `UncheckConstructionStageService` |
| KS-05 | Progres = jumlah bobot baris terbawah yang dicentang. | `RecalculateProjectProgressService` |
| KS-06 | Tahap yang sudah ditagih terkunci. Super Admin bisa override dengan alasan, hanya antara selesai dan belum. | `OverrideLockedStageService` |
| KS-07 | Selama project Terkendala, centang dan batal centang ditolak. | `ProjectMutation::ensureRunning()` |
| KS-08 | Project lama tanpa planning memakai aturan struktur tahap Konsultan (K-04). | `ManageProjectStagesService` |

### Kurva S

| Kode | Aturan |
| --- | --- |
| KS-16 | Hanya tersedia bila ada planning final. |
| KS-17 | Rencana dibagi rata per hari sepanjang jadwal tiap baris. Realisasi memakai tanggal selesai. |
| KS-18 | Bisa diunduh sebagai PDF berisi grafik dan tabel mingguan. |

Minggu dihitung per 7 hari sejak project mulai, bukan minggu kalender. Deviasi = realisasi − rencana. Bila project berjalan melewati tanggal selesai, grafik memanjang sampai hari ini. Contoh hitungan ada di komentar `SCurveCalculator`.

### Excel planning

- Kolom No memakai bentuk `1` untuk tahap dan `1.1` untuk sub-pekerjaan, dan harus urut.
- Bobot hanya diisi di tahap. Tanggal boleh berupa tanggal Excel, `05/12/2026` (tanggal/bulan/tahun), atau `2026-12-05`. Poin pekerjaan dipisah tanda `|`.
- File unduhan berisi lembar Planning (dibaca import) dan Cara Isi (petunjuk). Sel abu-abu dihitung otomatis, dan sel tanggal menolak tanggal di luar periode project.
- Import menampilkan pratinjau, lalu **mengganti seluruh isi** planning Draft. Satu kesalahan saja menolak seluruh file.
- Pada revisi, baris dicocokkan dari nama dan tahap induknya. Baris yang diganti namanya dianggap baris baru.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Planning | `CreateProjectPlanningService`, `SaveProjectPlanningService`, `FinalizeProjectPlanningService`, `CreatePlanningRevisionService`, `CopyProjectPlanningService`, `ImportProjectPlanningService` di `app/Services/Project/` |
| Pelaksanaan | `CheckConstructionStageService`, `UncheckConstructionStageService`, `StageTree` |
| Tahap dua level | `app/Traits/HasTwoLevelStages.php` |
| Gantt dan Kurva S | `BuildStageGanttService`, `BuildProjectSCurveService`, `app/Services/Project/SCurve/` |
| Model | `TransProjectPlanningHd`, `TransProjectPlanningDt`, `TransProjectDt` |
| Halaman | `Pages/ManageProjectPlanning.php`, `Pages/ProjectSCurve.php`, dan `RelationManagers/ConstructionStagesRelationManager.php` di `app/Filament/Resources/TransProjectHds/` |

Planning diubah dengan izin `ManagePlanning:TransProjectHd` (PPIC). Semua yang bisa melihat project bisa membuka planning dan Kurva S.

## 6. Jebakan

- **`SANITRA_ALLOW_FUTURE_COMPLETION_DATE` harus mati di produksi.** Saklar ini melonggarkan KS-03 untuk uji manual.
- **Urutan baris saat revisi.** Semua nomor dipindah ke angka sementara dulu, dan model harus dimuat ulang sebelum diperbarui (`c913aa5`).
- **Pembulatan.** Total dibulatkan 6 desimal sebelum dibulatkan ke bawah. Tanpa itu, 33,33… × 3 menjadi 99.
- **`planning()` dan `finalPlanning()` berbeda.** Yang pertama versi terbaru, bisa Draft. Yang kedua versi Final terbaru.

## 7. Test

| Spec di `tests/e2e/flows/konstruksi/` | Cakupan |
| --- | --- |
| `master-tahap.spec.ts` | Master tahap dua level |
| `planning.spec.ts` | Gantt, finalisasi |
| `planning-import-negatif.spec.ts` | Import yang salah, akses |
| `revisi-excel.spec.ts` | Unduh, import, salin, revisi |
| `pelaksanaan.spec.ts` | Centang, kunci invoice, kendala, penyelesaian |
| `bast.spec.ts` | BAST I dan II |

## 8. Belum ada

- **Bobot dari nilai pekerjaan (BOQ).** Disebut sebagai arah ke depan di rancangan, belum dikerjakan.
- **Pembagian rencana manual per minggu** di Kurva S. Di luar ruang lingkup (KS-17).
