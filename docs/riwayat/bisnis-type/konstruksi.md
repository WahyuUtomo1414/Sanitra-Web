# Bisnis Type — Project Konstruksi

> **Arsip, bukan acuan.** Digantikan [konstruksi.md](../../modul/konstruksi.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status:** Paket A dikerjakan di branch `feat/kontruksi`; paket B dan C termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag. E2E lulus 22 November 2026 · **Tanggal:** 22 November 2026
**Acuan utama:** SRS Aplikasi Web Internal Sanitra v2.0 (10 November 2026) bagian 3.7 (3.7.1–3.7.4), 3.9, 3.14, 4.1, ERD bagian 2 dan 3; Penawaran Tambahan SQ/2026/11/0001
**Bahan pendukung:** `Berkas/UML/Sanitra_UML_Konstruksi.pdf` (draft pra-SRS v2.0), sketsa klien `Berkas/Draft/Work flow konstruksi_261109_120300.pdf`, catatan meeting [work/2026-11-09.md](../work/2026-11-09.md)
**Task pengerjaan:** [task/konstruksi/](../../task/konstruksi/README.md)

Dokumen ini menjelaskan alur project Konstruksi menurut SRS v2.0 dan cara menerapkannya di atas kode Konsultan yang sudah berjalan. Kedudukan SRS dijelaskan di [srs.md](../../srs.md): alur makro mengikuti SRS, detail teknis boleh berbeda. Bila UML draft atau catatan meeting bertentangan dengan SRS v2.0, SRS v2.0 yang dipakai (UML masih memuat "Invoice DP" dan menandai S-Curve sebagai CR; keduanya sudah tidak berlaku).

## 1. Ruang lingkup dan paket

| Paket | Isi | Dasar | Kapan dikerjakan |
| --- | --- | --- | --- |
| **A. Alur dasar** | Tipe project Konstruksi, master workflow Konstruksi, tahap dengan checklist (centang), kendala project (`trans_project_issue`, status Berjalan / Terkendala), BAST I dan II lewat modul BAST | Nilai kontrak awal SQ/2026/09/0001, SRS 3.7 dan 3.7.1 | **Ruang lingkup paket ini.** Boleh dikerjakan sekarang |
| **B. Planning** | Planning draft → final (baseline), tahap pelaksanaan dibuat dari planning | SRS 3.7.2–3.7.3 | **Termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag** |
| **C. Kurva S** | Grafik dan tabel rencana vs realisasi per minggu, export PDF | SRS 3.7.4 | **Termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag** |

**Keputusan berlaku (21 November 2026, terakhir):** Penawaran Tambahan SQ/2026/11/0001 (Planning dan Kurva S Konstruksi, Support Service, BAST) dan SRS v2.0 **sudah ditandatangani**, dan Sanitra sudah membayar DP. Seluruh isi Penawaran Tambahan termasuk ruang lingkup kontrak. Akibatnya:

- Planning (paket B) dan Kurva S (paket C) **aktif untuk semua project Konstruksi**. Feature flag `SANITRA_FEATURE_CONSTRUCTION_PLANNING` yang sempat dibuat hari yang sama **dihapus**; tidak ada saklar.
- Project Konstruksi baru selalu dibuat tanpa tahap dan dengan planning versi 1 Draft (KS-09). Tahap pelaksanaan baru ada setelah planning difinalisasi.
- Alur §2.1 (tahap langsung disalin dari workflow) hanya berlaku bagi project Konstruksi lama yang dibuat sebelum paket B dan tidak punya planning.

**Riwayat keputusan yang sudah tidak berlaku:** pagi 21 November, Planning dan Kurva S sempat diputuskan "tidak jadi" (akan ditawarkan lewat quotation baru); siang harinya diputuskan dikerjakan di balik flag yang mati bawaan; sore harinya flag dihapus karena Penawaran Tambahan sudah ditandatangani dan DP dibayar.

## 2. Ringkasan alur

### 2.1 Alur dasar (paket A; kini hanya project Konstruksi lama tanpa planning)

1. Marketing membuat quotation bertipe **Konstruksi** dengan skema termin, sama seperti Konsultan. Tidak ada DP wajib.
2. Quotation disetujui → Sales Order **Berjalan**, termin Menunggu.
3. PPIC membuat project dari Sales Order. Sistem menyalin tahap dari master workflow Konstruksi (nama, detail, bobot, urutan).
4. PPIC boleh menyesuaikan struktur tahap selama belum ada termin ditagih (sama dengan K-04 Konsultan).
5. Teknis atau PPIC **mencentang** tahap yang selesai, dengan tanggal selesai (bawaan hari ini) dan catatan opsional. Membatalkan centang wajib alasan.
6. Progress project = jumlah bobot tahap yang dicentang. Termin Siap Ditagih saat progress ≥ threshold, invoice, pembayaran, dan penguncian tahap sama persis dengan Konsultan.
7. Bila pekerjaan terhambat, Teknis atau PPIC mencatat kendala → project **Terkendala**. PPIC menyelesaikan kendala → project kembali **Berjalan**. (Mekanisme kendala Konsultan dipakai ulang.)
8. Dokumen BAST I dan BAST II dibuat dari modul BAST pada project (opsional per tahap).
9. Progress 100% dan seluruh termin Lunas → project Selesai, Sales Order Selesai.

### 2.2 Dengan Planning dan Kurva S (paket B dan C — alur project Konstruksi baru)

> Termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

Langkah 3 dan 4 di atas diganti:

3. PPIC membuat project dari Sales Order. Sistem **tidak** langsung membuat tahap; sistem membuat **planning versi 1 berstatus Draft** berisi draf tahap dari master workflow Konstruksi.
4. PPIC mengisi planning: nama tahap, detail, bobot, tanggal mulai dan selesai rencana. Total bobot 100 dan tanggal berada dalam periode project.
5. PPIC **memfinalisasi** planning. Planning menjadi baseline yang tidak dapat diubah, dan sistem membuat tahap pelaksanaan dari planning dengan bobot yang sama.
6. Selanjutnya langkah 5–9 alur dasar berlaku.
7. Semua pengguna yang dapat melihat project dapat membuka halaman **Kurva S** (rencana vs realisasi per minggu) dan mengunduh PDF-nya.

```mermaid
flowchart TD
    SO[SO Berjalan] --> P[PPIC buat Project]
    P --> PL[Planning v1 Draft dari workflow]
    PL --> ED[PPIC isi tahap, bobot, tanggal]
    ED --> V{Bobot 100 dan tanggal valid?}
    V -->|Tidak| ED
    V -->|Ya| FN[Finalisasi: baseline + generate tahap pelaksanaan]
    FN --> CH[Teknis/PPIC centang tahap selesai]
    CH --> PR[Progress = Σ bobot tahap dicentang]
    PR --> TH{Progress ≥ threshold?}
    TH -->|Ya| INV[Termin Siap Ditagih → invoice → pembayaran]
    TH -->|Tidak| CH
    INV --> DONE{Progress 100% dan semua termin Lunas?}
    DONE -->|Belum| CH
    DONE -->|Ya| END([Project Selesai, SO Selesai])
    PR -.-> SC[Kurva S: rencana vs realisasi]
```

## 3. Data

### 3.1 Tipe project dan master workflow

Kode perlu tahu sebuah project berperilaku Konsultan atau Konstruksi tanpa mencocokkan nama. Tambah kolom `category` di `ms_project_type` dengan enum `ProjectCategory`: `konsultan`, `konstruksi`, `support_service`. Di layar kolom ini berlabel **Alur Kerja**.

Tipe dan alur kerja punya peran berbeda (keputusan 21 November 2026). Tipe menyimpan nama, perusahaan, dan master workflow, dan boleh bertambah. Alur kerja hanya memilih mesin: ubah status, centang, atau kontrak periode. Dua tipe boleh berbagi alur yang sama dengan daftar tahap berbeda, misalnya tipe Konstruksi untuk perusahaan lain. Alur kerja terkunci setelah tipe dipakai quotation atau project.

Workflow Konstruksi awal diambil dari sketsa klien. **Bobot di bawah dipakai sebagai nilai awal** (keputusan 21 November 2026); Sanitra dapat mengubahnya lewat menu Master Workflow. Ke depan, daftar tahap ini akan berperan seperti BOQ (bill of quantities) per project, sehingga bobot bisa diturunkan dari porsi nilai pekerjaan. Itu belum termasuk paket ini. Total 100:

| No | Tahap | Detail pekerjaan (dari sketsa) | Bobot usulan |
| --- | --- | --- | --- |
| 1 | Mobilisasi | Mobilisasi personel; Mobilisasi peralatan | 5 |
| 2 | Persiapan | Pembuatan bedeng; Pembuatan penutup proyek | 5 |
| 3 | Galian Tanah | – | 10 |
| 4 | Bekisting & Pembesian | – | 15 |
| 5 | Coring | – | 5 |
| 6 | Instalasi MEP | – | 20 |
| 7 | Finishing | Plester; Aci; Cat / water proofing; Pemasangan manhole | 15 |
| 8 | Test & Commissioning | – | 10 |
| 9 | BAST I | Serah terima pertama | 5 |
| 10 | Masa Pemeliharaan | – | 5 |
| 11 | BAST II | Serah terima akhir | 5 |

Konsekuensi bobot: selama masa pemeliharaan progress tertahan di 90% (bobot tahap 10 dan 11 belum dicentang), sehingga termin threshold 100% (biasanya retensi) baru Siap Ditagih setelah BAST II.

### 3.2 Project (`trans_project_hd`)

Tidak ada kolom baru. Tanggal mulai dan selesai project menjadi batas tanggal planning dan rentang Kurva S. Status project sama dengan Konsultan: `on_progress`, `blocked` (Terkendala), `completed`, `cancelled`. Pada Konstruksi, kondisi pekerjaan dipantau di level project lewat status ini (SRS 3.7.1).

### 3.3 Tahap pelaksanaan (`trans_project_dt`)

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Urutan, Nama, Detail, Bobot | ✓ | ✓ | Dari workflow (alur dasar) atau dari planning final (paket B). |
| Asal planning (`planning_dt_id`) | – | ✓ | Kolom baru; terisi bila tahap dibuat dari planning. |
| Tanggal Mulai dan Selesai | – | ✓ | Jadwal rencana; disalin dari planning bila ada. |
| Selesai (centang) | ✓ | – | Disimpan sebagai status tahap `completed` (lihat keputusan teknis §6 no. 2). Belum dicentang = `draft`. |
| Tanggal Selesai (`checked_at`) | Saat dicentang | ✓ | Kolom baru, tipe `date`. Bawaan tanggal centang, dapat diubah ke tanggal pekerjaan selesai. Dipakai sebagai tanggal realisasi Kurva S. |
| Dicentang Oleh (`checked_by`) | Saat dicentang | ✓ | Kolom baru, FK `users`. |
| Catatan | Saat batal centang | – | Keterangan penyelesaian, atau alasan batal centang. |
| Kunci (`editable`) | ✓ | ✓ | Tahap yang sudah ditagih terkunci, sama seperti Konsultan. |

Status `on_progress` dan `blocked` pada tahap **tidak dipakai** di Konstruksi; kendala dicatat di level project.

### 3.4 Planning (`trans_project_planning_hd`) — paket B

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Project | ✓ | ✓ | Project Konstruksi pemilik planning. |
| Versi | ✓ | ✓ | Nomor baseline. Paket ini hanya versi 1 (lihat §5 KS-14). |
| Catatan | – | – | Keterangan planning. |
| Difinalisasi Oleh / Pada | – | ✓ | Terisi saat finalisasi. |
| Status | ✓ | ✓ | Tipe status baru `planning`: `draft`, `final`. |

### 3.5 Tahap planning (`trans_project_planning_dt`) — paket B

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Urutan | ✓ | ✓ | Unik dalam satu planning. |
| Nama Tahap dan Detail | ✓ | ✓ | Draf dari master workflow Konstruksi, dapat diubah. Detail berbentuk JSON daftar poin, sama dengan tahap. |
| Asal Workflow | – | ✓ | Kosong untuk tahap tambahan. |
| Bobot | ✓ | ✓ | Total wajib 100. |
| Tanggal Mulai dan Selesai | ✓ | – | Tanggal selesai ≥ tanggal mulai, keduanya di dalam periode project. |
| Catatan | – | – | Keterangan tahap. |

### 3.6 Kurva S — paket C

Tidak ada tabel. Kurva S dihitung saat halaman dibuka dari planning final dan tahap pelaksanaan (UML menyebutnya `SCurveProjection`, "bukan tabel"). Rumus di §4.

### 3.7 Log monitoring

Dipakai ulang dari Konsultan. Setiap centang dan batal centang dicatat sebagai log `status` (status sebelum/sesudah, progress sebelum/sesudah, catatan). (Paket B: finalisasi planning dicatat sebagai log level project berjenis baru `planning`.)

### 3.8 Kendala project (`trans_project_issue`)

Pada Konstruksi, kondisi pekerjaan dipantau di level project (SRS 3.7.1), dan status **Terkendala** project diwujudkan lewat kendala project yang sama dengan Konsultan ([konsultan.md](konsultan.md) §2.4; penyimpangan teknis no. 1 di [srs.md](../../srs.md) §3). Tidak ada tabel atau kolom baru.

| Hal | Perilaku di Konstruksi |
| --- | --- |
| Siapa mencatat | Teknis atau PPIC (izin `CreateIssue:TransProjectHd`) |
| Isi | Tanggal, uraian, tahap terkait (opsional, pilihan dari tahap pelaksanaan), lampiran foto/PDF di `ms_document` |
| Efek | Project menjadi `blocked` (Terkendala); centang dan batal centang ditolak (KS-07); invoice dan pembayaran tetap jalan (K-18) |
| Penyelesaian | PPIC atau super_admin dengan catatan wajib; project kembali `on_progress` setelah kendala terbuka terakhir selesai (K-19, K-20) |
| Riwayat | Kendala selesai tidak bisa dibuka lagi; kejadian baru = baris baru (K-21) |
| Status tahap Terkendala | Tidak dipakai di Konstruksi; tahap hanya punya centang. Kendala yang menyangkut satu tahap dicatat sebagai kendala project dengan tahap terkait diisi |

Contoh kendala konstruksi: hujan menghentikan galian, material terlambat, izin lingkungan tertahan, perubahan desain dari klien.

### 3.9 Tahap bertingkat (29 November 2026)

Tahap Konstruksi bisa punya **sub-pekerjaan** (2 level: `1`, `1.1`). Rancangan dan keputusan K1–K11 ada di [task/konstruksi-bertingkat](../../task/konstruksi-bertingkat/README.md). Ringkasnya:

- Bobot hanya diisi di tahap; sub-pekerjaan mendapat bobot tahap ÷ jumlah sub (dihitung, tidak disimpan).
- Tanggal diisi di sub-pekerjaan; tanggal tahap = rentang sub-nya.
- Realisasi dicentang di baris daun (checkbox di kolom kanan). Tahap selesai otomatis bila semua sub selesai.
- Progres project = Σ bobot efektif daun selesai, **dibulatkan ke bawah**; Kurva S memakai desimal.
- Planning bisa direvisi (versi 2 dst.); baris yang sudah selesai atau ditagih tidak boleh dihapus di revisi. Kurva S memakai final terbaru dengan garis pembanding versi 1.
- Konsultan tidak berubah: tetap datar.

## 4. Rumus Kurva S (paket C)

Mengikuti SRS 3.7.4. Semua angka dalam persen bobot (0–100).

**Minggu.** Minggu ke-1 dimulai pada tanggal mulai project, bukan hari Senin. Minggu ke-n = `start_date + 7(n−1)` sampai `start_date + 7n − 1`. Minggu terakhir dipotong di tanggal selesai project. Jumlah minggu = `ceil(jumlah hari project / 7)`.

**Rencana.** Untuk tiap tahap planning dengan bobot `w`, durasi `d = end − start + 1` hari, bobot per hari `w / d`. Rencana kumulatif di akhir minggu n = Σ `w × hari_terlewati / d`, dengan `hari_terlewati` = jumlah hari tahap itu yang sudah lewat sampai akhir minggu n (0 sampai `d`). Rencana minggu ke-n = kumulatif n − kumulatif n−1. Dibulatkan 2 desimal; minggu terakhir dipaksa 100.

**Project terlambat.** Bila tahap dicentang setelah tanggal selesai project, rentang minggu diperpanjang sampai maksimum(tanggal selesai project, `checked_at` terakhir, hari ini bila project masih berjalan). Rencana setelah tanggal selesai project tetap 100 (disetujui 21 November 2026).

**Kendala.** Periode project Terkendala (dari tanggal kendala sampai tanggal diselesaikan) ditandai di grafik dan tabel sebagai keterangan, supaya deviasi negatif bisa dijelaskan. Penandaan ini tidak mengubah angka rencana maupun realisasi.

**Realisasi.** Realisasi kumulatif di akhir minggu n = Σ bobot tahap pelaksanaan berstatus `completed` dengan `checked_at` ≤ akhir minggu n. Hanya dihitung untuk minggu yang sudah dimulai (awal minggu ≤ hari ini); minggu berikutnya kosong, sehingga garis realisasi berhenti di minggu berjalan.

**Deviasi** = realisasi kumulatif − rencana kumulatif. Positif berarti lebih cepat dari rencana.

**Contoh.** Project 1–28 Juli (4 minggu). Tahap A bobot 40, 1–14 Juli; tahap B bobot 60, 8–28 Juli. Rencana kumulatif: M1 = 40×7/14 = 20,00; M2 = 40 + 60×7/21 = 60,00; M3 = 40 + 60×14/21 = 80,00; M4 = 100. Bila A dicentang 12 Juli dan B belum, realisasi M1 = 0, M2 = 40, deviasi M2 = −20.

Karena realisasi hanya bertambah saat tahap dicentang, garisnya bertangga. Ini sesuai SRS; progress parsial per tahap di luar ruang lingkup.

## 5. Aturan bisnis

Aturan Konsultan K-01, K-05 s/d K-07, K-10 s/d K-22 di [konsultan.md](konsultan.md) §3 berlaku juga untuk Konstruksi. Aturan khusus Konstruksi:

| Kode | Aturan | Sumber SRS | Paket |
| --- | --- | --- | --- |
| KS-01 | Perilaku project ditentukan `ms_project_type.category`, bukan nama tipe. | Teknis | A |
| KS-02 | Tahap Konstruksi dikelola dengan centang. Aksi Ubah Status (Draft/Berjalan/Terkendala/Selesai) tidak tersedia untuk Konstruksi; service menolaknya. | 3.7.1 | A |
| KS-03 | Mencentang tahap: tanggal selesai bawaan hari ini, boleh diubah, tidak boleh di masa depan. Mencatat pengguna dan waktu. | 3.7.1 | A |
| KS-04 | Membatalkan centang wajib alasan. | 3.7.1 | A |
| KS-05 | Progress project = jumlah bobot tahap yang dicentang. | 3.7.1 | A |
| KS-06 | Tahap yang sudah ditagih terkunci; centang dan batal centang ditolak. Super admin dapat override dengan alasan (hanya antara dicentang dan belum). | 3.7.1, 3.6.3 | A |
| KS-07 | Kendala project (`trans_project_issue`) berlaku penuh untuk Konstruksi: mencatat kendala membuat project Terkendala, dan selama itu centang dan batal centang ditolak (sama dengan K-17 s/d K-21). | 3.7.1, penyimpangan teknis | A |
| KS-08 | Tanpa planning (hanya project Konstruksi lama sebelum paket B), struktur tahap boleh disunting PPIC selama belum ada termin ditagih (sama dengan K-04). | 3.7 | A |
| KS-09 | Project Konstruksi baru dibuat tanpa tahap; sistem membuat planning versi 1 Draft dari master workflow. | 3.7.2 | B |
| KS-10 | Tahap planning dapat ditambah, dihapus, diubah, dan diurutkan selama planning Draft. | 3.7.3 | B |
| KS-11 | Finalisasi ditolak bila total bobot ≠ 100, ada tanggal kosong, tanggal selesai < tanggal mulai, atau tanggal di luar periode project. | 3.7.3 | B |
| KS-12 | Finalisasi, pembuatan tahap pelaksanaan, dan log berjalan dalam satu transaksi database. | 3.15 | B |
| KS-13 | Planning final tidak dapat diubah. Struktur tahap pelaksanaan yang dibuat dari planning juga tidak dapat disunting (nama, bobot, urutan); yang boleh hanya centang dan catatan. | 3.7.3 | B |
| KS-14 | Satu project satu planning final. Revisi baseline (versi 2 dst.) di luar paket ini. | 3.7.3 | B |
| KS-15 | Sebelum planning final, project tidak punya tahap: progress 0 dan tidak ada yang bisa dicentang. Termin threshold 0% tetap Siap Ditagih saat project dibuat. | 3.7.2 | B |
| KS-16 | Kurva S hanya tersedia untuk project yang punya planning final. | 3.7.4 | C |
| KS-17 | Rencana dibagi rata per hari sepanjang tanggal tahap planning; realisasi memakai tanggal selesai tahap. Distribusi manual per minggu di luar ruang lingkup. | 3.7.4 | C |
| KS-18 | Kurva S dapat diexport ke PDF berisi grafik dan tabel per minggu. | 3.7.4 | C |

## 6. Keputusan teknis (usulan, dicatat ke srs.md §3 setelah disetujui)

| No | Di SRS | Usulan di aplikasi | Alasan |
| --- | --- | --- | --- |
| 1 | Tipe project dibedakan dari nama | Kolom `ms_project_type.category` + enum `ProjectCategory`, label **Alur Kerja**, terkunci setelah tipe dipakai. **Disetujui 21 November 2026**, dicatat di [srs.md §3](../../srs.md) | Nama tipe bisa diubah Owner; logika tidak boleh bergantung pada teks. Tipe bisa bertambah per perusahaan atau varian pekerjaan, sedangkan alurnya tetap tiga |
| 2 | `trans_project_dt.is_checked` boolean | Tidak dibuat. Centang = status tahap `completed`, belum = `draft`; ditambah `checked_at` (date) dan `checked_by` | Seluruh logika progress, Ready to Bill, kunci tahap saat invoice, void, override, dan penutupan otomatis sudah memakai status `completed`; tidak perlu jalur kedua |
| 3 | `checked_at` (waktu centang) | `checked_at` bertipe `date` dan berarti tanggal pekerjaan selesai (bisa diubah); waktu centang sebenarnya ada di `updated_at` dan log monitoring | SRS meminta "Tanggal Selesai bawaan tanggal centang, dapat disesuaikan"; Kurva S butuh tanggal pekerjaan, bukan waktu input |
| 4 | Status Terkendala project dengan catatan | Memakai kendala project `trans_project_issue` | Sudah diputuskan untuk semua tipe (srs.md §3 no. 1) |
| 5 | `work_detail` text | JSON daftar poin, juga di `trans_project_planning_dt` | Konsisten dengan keputusan 15 November |
| 6 | Hak akses "Project, tahap, planning: Teknis Kelola" | Planning dikelola PPIC (izin `ManagePlanning:TransProjectHd`); centang tahap oleh Teknis dan PPIC | Mengikuti pembagian role 15 November |

## 7. Pertanyaan terbuka

Sebagian pertanyaan meeting 8 November sudah dijawab SRS v2.0: Planning masuk addendum (Penawaran Tambahan, kini sudah ditandatangani), bobot planning sama dengan bobot pelaksanaan, actual memakai tahap selesai, rencana dibagi rata per minggu, dan termin Konstruksi memakai threshold progress (bukan approval BAST/milestone). Yang masih perlu dijawab:

**Sudah dijawab pemilik project (21 November 2026):**

| No | Pertanyaan | Jawaban |
| --- | --- | --- |
| 1 | Apakah Planning + Kurva S dari Penawaran Tambahan jadi? | **Jadi.** Penawaran Tambahan dan SRS v2.0 sudah ditandatangani dan DP dibayar (21 November 2026). Paket B dan C aktif untuk semua project Konstruksi, tanpa flag. (Jawaban sebelumnya "tidak jadi" sudah tidak berlaku.) |
| 2 | Bobot dan detail workflow Konstruksi (§3.1)? | **Pakai yang sekarang.** Ke depan workflow berperan seperti BOQ |
| 3 | Kurva S untuk project terlambat? | **Diperpanjang** sampai minggu realisasi terakhir (§4), dan kendala project ikut ditandai |

**Masih terbuka:**

| No | Pertanyaan | Usulan bawaan bila tidak dijawab |
| --- | --- | --- |
| 8 | Perubahan tahap di satu project (tambah tahap, ubah detail pekerjaan) otomatis disimpan ke master workflow? | **Tidak otomatis.** Disediakan aksi eksplisit **Simpan sebagai Template** di halaman project, lihat §7.1 |
| 4 | Tanggal planning harus di dalam periode project (SRS). Bila periode project diubah lewat Edit setelah planning final, apa yang terjadi? | Edit tanggal project ditolak bila membuat tahap planning final keluar periode |
| 5 | Checklist per poin detail pekerjaan (catatan agent-briefing §3 "ditunda sampai Konstruksi")? | **Tidak dibuat.** SRS hanya meminta centang per tahap |
| 6 | Apakah mencentang tahap "BAST I/II" mensyaratkan dokumen BAST berstatus Ditandatangani? | **Tidak.** SRS 3.9: BAST tidak mengubah status termin; keduanya berdiri sendiri |
| 7 | Termin yang ingin ditagih saat BAST I | Tidak perlu fitur: Marketing mengisi threshold = bobot kumulatif sampai tahap BAST I (contoh workflow §3.1: 90) |

Pertanyaan no. 4 berlaku untuk paket B (planning); sudah dikerjakan sesuai usulan bawaan.

### 7.1 Usulan: perubahan tahap tidak otomatis menulis ke master workflow

Tahap di project adalah **salinan** (snapshot) dari master workflow saat project dibuat. Usulan pemilik project: perubahan atau penambahan tahap di project otomatis disimpan ke master. Usulan pengembang adalah **tidak otomatis**, dengan alasan:

1. **Satu master dipakai semua project berikutnya.** Penyesuaian khusus satu klien (misalnya tambah tahap "Pembongkaran pagar lama") akan ikut muncul di semua project Konstruksi baru tanpa disadari.
2. **Bobot master harus tetap 100.** Menambah satu tahap di project berarti bobot tahap lain di project itu diubah. Menyalin otomatis berarti menimpa bobot master dari satu project saja, dan dua project yang menyunting bersamaan akan saling menimpa.
3. **Jejak audit.** Perubahan master sebaiknya keputusan sadar oleh orang yang berwenang, bukan efek samping dari pekerjaan harian di lapangan.

Alternatif yang diusulkan, tetap memenuhi kebutuhan "tidak perlu input ulang":

| Opsi | Cara kerja | Catatan |
| --- | --- | --- |
| **A. Simpan sebagai Template** (direkomendasikan) | Aksi di halaman project: menyalin struktur tahap project (nama, detail, bobot, urutan) menjadi master workflow tipe project tersebut, menggantikan yang lama, setelah konfirmasi. Izin khusus (Admin dan PPIC). Master lama dinonaktifkan, tidak dihapus | Satu klik, sadar, bisa diaudit lewat activity log |
| B. Tambah ke master per tahap | Aksi per baris tahap "Tambahkan ke master": hanya tahap baru atau poin detail baru yang ditambahkan; bobot master tidak diubah dan tetap disusun di menu Master Workflow | Cocok bila yang sering bertambah hanya poin detail pekerjaan |
| C. Otomatis | Setiap simpan struktur tahap juga menulis master | Tidak disarankan, karena tiga alasan di atas |

Opsi ini berlaku sama untuk Konsultan. Bila disetujui, task-nya ditambahkan ke [task/konstruksi/](../../task/konstruksi/README.md).

## 8. Mapping kode saat ini

Keterangan: **Pakai ulang** = tidak diubah, **Ubah** = disesuaikan, **Baru** = dibuat.

| Objek | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| `ms_project_type` | Hanya `code`, `name`, `company_id` | Ubah | Kolom `category` |
| `ProjectSeeder` | Hanya Konsultan; "Kontraktor" ada di daftar usang | Ubah | Tambah tipe Konstruksi + 11 tahap |
| `trans_project_dt` | Ada `start_date`, `end_date`, `editable`, status | Ubah | `planning_dt_id`, `checked_at`, `checked_by` |
| Tabel planning | Belum ada | Baru (B) | `trans_project_planning_hd/dt`, status `planning` |
| `CreateProjectFromSalesOrderService` | Selalu menyalin tahap dari workflow | Ubah | Bila Konstruksi: buat planning draft, bukan tahap |
| `UpdateProjectStageStatusService` | Untuk semua tipe | Ubah | Tolak project Konstruksi |
| `ManageProjectStagesService` | Untuk semua tipe | Ubah | Tolak bila project punya planning final |
| `OverrideLockedStageService` | Status bebas | Ubah | Untuk Konstruksi: hanya `draft` ↔ `completed`, isi/kosongkan `checked_at` dan `checked_by` |
| `RecalculateProjectProgressService`, `CheckTermReadyToBillService`, `CompleteProjectService`, invoice, void, kendala | Berbasis status `completed` | Pakai ulang | – |
| Service centang | Belum ada | Baru (A) | `CheckConstructionStageService`, `UncheckConstructionStageService` |
| Service planning | Belum ada | Baru (B) | `CreateProjectPlanningService`, `SaveProjectPlanningService`, `FinalizeProjectPlanningService` |
| Kurva S | Belum ada | Baru (C) | `SCurveCalculator`, `BuildProjectSCurveService`, halaman kustom, PDF |
| `StagesRelationManager` | Aksi Ubah Status, Override, Sunting Struktur | Ubah | Kolom dan aksi checklist untuk Konstruksi |
| Resource Project | View, relation manager | Ubah | Tombol Planning dan Kurva S, dua halaman kustom |
| `BastsRelationManager` / modul BAST | Sudah per project, opsional per tahap | Pakai ulang | – |
