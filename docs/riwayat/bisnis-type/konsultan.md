# Bisnis Type — Project Konsultan

> **Arsip, bukan acuan.** Digantikan [konsultan.md](../../modul/konsultan.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status:** Sudah diimplementasikan (paket task Konsultan selesai 15 November 2026; spec E2E belum dijalankan) · **Tanggal:** 15 November 2026
**Acuan utama:** SRS Aplikasi Web Internal Sanitra v2.0 (10 November 2026) bagian 2.5, 3.3–3.6, 3.10–3.12, 4.1, dan ERD bagian 2
**Task pengerjaan:** [task/konsultan/](../../task/konsultan/README.md)

Dokumen ini menjelaskan alur project Konsultan menurut SRS v2.0 dan memetakan kondisi kode saat ini terhadap alur tersebut. Bila dokumen lama di `docs/bisnis-flow/` atau PDF di `Berkas/UML` bertentangan dengan isi di sini, dokumen ini yang dipakai. Kedudukan SRS dijelaskan di [srs.md](../../srs.md): alur makro mengikuti SRS, detail teknis boleh berbeda.

## 1. Ringkasan alur

1. Marketing membuat quotation dengan tipe project Konsultan, item, dan skema termin (total 100%).
2. Quotation disetujui. Sistem membuat Sales Order berstatus **Berjalan**, menyalin item, dan mengunci nilai termin.
3. PPIC membuat project dari Sales Order Berjalan yang belum punya project, dengan mengisi PIC, nama, serta tanggal mulai dan selesai.
4. Sistem menyalin tahap dari master workflow Konsultan: nama, urutan, bobot, dan detail pekerjaan.
5. PIC menyesuaikan tahap (tambah, hapus, ubah nama, detail, urutan, bobot) selama belum ada termin yang ditagih. Total bobot wajib 100.
6. Tim Teknis memperbarui status tahap. Progress project = jumlah bobot tahap berstatus Completed.
7. Saat progress ≥ threshold termin, termin menjadi Ready to Bill dan Finance menerima email.
8. Finance membuat invoice. Tahap Completed terkunci.
9. Finance mengonfirmasi pembayaran. Invoice dan termin menjadi Paid.
10. Saat progress 100%, project menjadi Completed. Sales Order menjadi Selesai saat seluruh termin Paid (bisa setelah project selesai). Konsultan tidak memakai retensi.

Perbedaan terbesar dengan kode saat ini: **tidak ada lagi DP wajib**. Sales Order langsung Berjalan saat quotation disetujui, dan project dapat dibuat tanpa menunggu pembayaran apa pun.

## 2. Data

### 2.1 Project (`trans_project_hd`)

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Nomor Project | ✓ | ✓ | Awalan `PRO`. |
| Sales Order | ✓ | – | Sales Order Berjalan yang belum memiliki project. |
| Client, Company, Tipe Project | ✓ | ✓ | Dari Sales Order. |
| PIC | ✓ | – | Employee penanggung jawab. |
| Nama Project | ✓ | – | Nama pekerjaan. |
| Tanggal Mulai dan Selesai | ✓ | – | Tanggal selesai tidak boleh sebelum tanggal mulai. |
| Progress | ✓ | ✓ | Dihitung sistem. |
| Catatan | – | – | Catatan project. |

Tipe project Konsultan memakai alur kerja `konsultan` (`ms_project_type.category`). Cabang perilaku (ubah status tahap vs centang) ditentukan alur kerja, bukan nama tipe; tipe lain beralur `konsultan` berjalan persis sama.

Status project: `on_progress`, `blocked` (Terkendala), `completed`, `cancelled`. Status `blocked` tidak dipilih manual; ia mengikuti kendala project (bagian 2.4).

### 2.2 Tahap project (`trans_project_dt`)

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Urutan | ✓ | ✓ | Unik dalam satu project. |
| Nama Tahap | ✓ | ✓ | Dari master workflow, dapat diubah PIC. |
| Detail Pekerjaan | – | ✓ | Dari master workflow, dapat diubah PIC. |
| Bobot | ✓ | ✓ | Dari master workflow, dapat diubah PIC. Total wajib 100. |
| Asal Workflow | – | ✓ | Kosong untuk tahap yang ditambahkan PIC. |
| Tanggal Mulai dan Selesai | – | – | Tanggal pelaksanaan tahap. |
| Catatan | Saat Terkendala | – | Wajib bila status Terkendala atau status dimundurkan. |
| Kunci | ✓ | ✓ | Tahap yang sudah ditagih terkunci. |
| Status | ✓ | ✓ | Awalnya Draft. |

Status tahap: `draft` (belum dikerjakan), `on_progress`, `blocked` (Terkendala), `completed`.

### 2.3 Log monitoring (`trans_project_monitoring`)

Mencatat setiap perubahan status tahap: status dan progress sebelum dan sesudah, pengguna, waktu, dan catatan. Log tidak dapat diubah atau dihapus; koreksi dibuat sebagai log baru. Jenis log: `status`, `override`, `rework`.

Perubahan status di level project (karena kendala dibuka atau diselesaikan) juga dicatat di tabel ini, dengan tahap dikosongkan.

### 2.4 Kendala project (`trans_project_issue`)

Kendala adalah kejadian yang menghentikan pekerjaan project untuk sementara. Satu project dapat mengalami kendala berkali-kali, dan riwayatnya tetap tersimpan. Ini penyimpangan teknis dari SRS (lihat [srs.md §3](../../srs.md)) dan berlaku untuk semua tipe project.

| Field | Wajib | Otomatis | Keterangan |
| --- | --- | --- | --- |
| Project | ✓ | ✓ | Project pemilik kendala. |
| Tahap terkait | – | – | Diisi bila kendala menyangkut satu tahap. Tidak mengubah status tahap. |
| Tanggal kendala | ✓ | ✓ | Bawaan hari ini, dapat diubah. |
| Uraian kendala | ✓ | – | Apa kendalanya. |
| Lampiran | – | – | Nol atau lebih file (PDF, JPG, PNG), disimpan di `ms_document`. |
| Diselesaikan oleh / pada | Saat diselesaikan | ✓ | Pengguna dan waktu penyelesaian. |
| Catatan penyelesaian | Saat diselesaikan | – | Bagaimana kendala diselesaikan. |
| Status | ✓ | ✓ | `open` (Terbuka) atau `resolved` (Terselesaikan). |

Kendala diisi lewat form tersendiri di halaman project (bukan lewat form project).

Dua jenis "terkendala" yang berbeda:

- **Status tahap Terkendala** (`project_dt.blocked`): penanda ringan pada satu tahap, cukup dengan catatan. Tidak membekukan project.
- **Kendala project**: kejadian resmi dengan uraian, lampiran, dan penyelesaian. Membekukan seluruh project.

## 3. Aturan bisnis

| Kode | Aturan | Sumber SRS |
| --- | --- | --- |
| K-01 | Project hanya dibuat dari Sales Order Berjalan yang belum memiliki project. Satu Sales Order paling banyak satu project. | 3.4, 3.5 |
| K-02 | Tahap awal disalin dari master workflow tipe project, termasuk detail pekerjaan. | 3.6 |
| K-03 | Progress project = jumlah bobot tahap Completed. Tahap On Progress atau Terkendala belum menambah progress. | 3.6.3 |
| K-04 | PIC boleh menambah, menghapus, dan mengubah nama, detail, urutan, serta bobot tahap selama belum ada termin yang ditagih. | 3.6.3 |
| K-05 | Penyimpanan struktur tahap ditolak bila total bobot tidak sama dengan 100. | 3.6.3 |
| K-06 | Saat invoice dibuat, seluruh tahap Completed pada project dikunci. | 3.6.3, 3.10 |
| K-07 | Tahap terkunci hanya dapat diubah Owner / Super Admin lewat override dengan alasan, dan tercatat sebagai log override. | 3.6.3 |
| K-08 | Status tahap yang dimundurkan (misalnya Completed ke On Progress) wajib disertai alasan. | 3.6.3 |
| K-09 | Status Terkendala wajib disertai catatan. | 3.6.2 |
| K-10 | Setiap perubahan status tercatat di log monitoring yang append-only. | 3.6.3 |
| K-11 | Termin menjadi Ready to Bill ketika progress ≥ threshold dan termin belum masuk invoice aktif. Finance menerima email. | 3.6.3 |
| K-12 | Invoice dibatalkan: termin kembali Ready to Bill, dan kunci tahap dibuka bila tidak ada invoice aktif lain pada project. | 3.10 |
| K-13 | Sales Order menjadi Selesai otomatis ketika project selesai dan seluruh termin Paid. Project sendiri sudah Selesai saat progress 100%, walau termin terakhir belum dibayar. | 3.4.1 |
| K-14 | Sales Order ditutup manual oleh Owner: project yang masih berjalan ikut dibatalkan. | 3.4.1 |
| K-15 | Pekerjaan tambahan yang signifikan dibuat sebagai Sales Order baru, bukan dengan menambah tahap. | 3.6.3 |
| K-16 | Setelah project dibuat, sistem mengirim email kepada tim Teknis dan PIC project. | 3.5, 3.12 |
| K-17 | Kendala hanya dapat dibuat pada project `on_progress` atau `blocked`. Saat kendala dibuat, project menjadi `blocked`. | Penyimpangan teknis |
| K-18 | Selama project `blocked`, progress dibekukan total: status tahap tidak dapat diubah, struktur tahap tidak dapat disunting, dan override ditolak. Invoice dan pembayaran tetap berjalan. | Penyimpangan teknis |
| K-19 | Kendala diselesaikan oleh PPIC atau Owner / Super Admin, dengan catatan penyelesaian wajib. | Penyimpangan teknis |
| K-20 | Saat kendala terbuka terakhir diselesaikan, project kembali `on_progress`. Bila masih ada kendala terbuka lain, project tetap `blocked`. | Penyimpangan teknis |
| K-21 | Kendala yang sudah diselesaikan tidak dapat diubah atau dibuka kembali; kendala baru dibuat sebagai baris baru. | Penyimpangan teknis |
| K-22 | Penutupan manual Sales Order membatalkan project yang `on_progress` maupun `blocked`. | 3.4.1 |

Aturan termin yang berubah di sisi quotation (berlaku untuk semua tipe project):

| Kode | Aturan | Sumber SRS |
| --- | --- | --- |
| S-01 | Tidak ada DP wajib. Sales Order langsung Berjalan saat quotation disetujui. | 2.5, 3.4 |
| S-02 | Threshold antartermin tidak boleh sama. | 3.3.3 |
| S-03 | Status Sales Order hanya `open` (Berjalan) dan `closed` (Selesai atau Dibatalkan, sesuai alasan penutupan). | 4.1 |

## 4. Mapping kode saat ini terhadap SRS v2.0

> **Riwayat.** Kolom "Kondisi sekarang" di bagian ini menggambarkan kode **sebelum** paket Konsultan dikerjakan (pagi 15 November 2026). Semua butir **Ubah** dan **Baru** sudah dikerjakan lewat [task/konsultan/](../../task/konsultan/README.md), kecuali yang ditandai "boleh ditunda" (`percentage` desimal dan `trigger_type`). Jangan memakai kolom itu sebagai gambaran kode saat ini.

Keterangan status: **Sesuai** = tidak perlu diubah, **Ubah** = sudah ada tetapi perlu disesuaikan, **Baru** = belum ada.

### 4.1 Database

| Objek | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| `trans_project_hd` | Semua kolom SRS untuk Konsultan sudah ada; `order_hd_id` unique. | Sesuai | – |
| `trans_project_dt.project_workflow_id` | Wajib (NOT NULL). | Ubah | Jadikan nullable agar PIC bisa menambah tahap manual. |
| `trans_project_dt.work_detail` | Belum ada. | Baru | Tambah kolom `text` nullable. |
| `trans_project_dt` kolom lain | `sequence`, `work_name`, `progress_weight`, tanggal, `notes`, `editable`, unique `(project_hd_id, sequence)`. | Sesuai | – |
| `trans_project_monitoring` | Kolom sama dengan ERD SRS; append-only dijaga di model. | Ubah | `project_dt_id` jadi nullable untuk log di level project. |
| `trans_project_issue` | Belum ada. | Baru | Tabel kendala project (bagian 2.4). |
| `ms_project_workflow.work_detail` | Belum ada (hanya `description`). | Baru | Tambah kolom `text` nullable. |
| `ms_status` tipe `project_dt` | `draft`, `on_progress`, `blocked`, `completed`. | Sesuai | – |
| `ms_status` tipe `project` | `on_progress`, `completed`, `cancelled`. | Ubah | Tambah `blocked`. |
| `ms_status` tipe `project_issue` | Belum ada. | Baru | `open`, `resolved`. |
| Alias polymorphic `ms_document` | Hanya `client` dan `employee`. | Ubah | Tambah `project_issue`. |
| `ms_status` tipe `order` | `draft` (Menunggu DP), `open`, `closed`. | Ubah | Hapus `draft`; pindahkan data lama ke `open`. |
| `trans_sales_term.percentage` | `tinyint`. | Ubah (boleh ditunda) | `decimal(5,2)` baru diperlukan untuk termin bulanan Support Service. |
| `trans_sales_term.trigger_type` | Belum ada. | Baru (boleh ditunda) | Untuk Konsultan nilainya selalu `progress`. Diperlukan saat Support Service. |

Kolom `planning_dt_id`, `is_checked`, `checked_at`, `checked_by` pada `trans_project_dt` adalah milik Konstruksi dan tidak termasuk pekerjaan Konsultan. Kolom `status_notes` pada `trans_project_hd` tidak dibuat; perannya digantikan tabel kendala.

### 4.2 Model dan enum

| Objek | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| `TransProjectHd`, `TransProjectDt`, `TransProjectMonitoring` | Relasi lengkap; monitoring menolak update dan delete. | Sesuai | – |
| `ProjectStageStatus`, `TermStatus` | Sudah sesuai daftar status SRS. | Sesuai | – |
| `ProjectStatus` | `OnProgress`, `Completed`, `Cancelled`. | Ubah | Tambah `Blocked`. |
| `StatusType` | Tujuh tipe. | Ubah | Tambah `ProjectIssue`. |
| Model dan enum kendala | Belum ada. | Baru | `TransProjectIssue`, `ProjectIssueStatus`. |
| `OrderStatus` | Masih punya `Draft` berlabel "Menunggu DP". | Ubah | Hapus case `Draft`. |
| `OrderCloseReason` | `completed`, `manual`. | Sesuai | – |
| Jenis log monitoring | Kolom `log_type` berupa string bebas, belum ada enum. | Baru | Enum `status`, `override`, `rework`. |
| `TransProjectDtObserver` | Menolak status Terkendala tanpa catatan. | Sesuai | – |

### 4.3 Service

| Service | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| `CreateProjectFromSalesOrderService` | Menolak bila invoice DP belum lunas. | Ubah | Hapus syarat DP lunas. |
| `CreateProjectStagesService` | Menyalin nama, urutan, bobot. | Ubah | Ikut menyalin `work_detail`. |
| `CheckTermReadyToBillService` | Termin Pending dengan threshold ≤ progress menjadi Ready to Bill, kirim email. | Sesuai | – |
| `CreateInvoiceFromTermsService` | Sudah mengunci tahap Completed saat invoice dibuat. | Sesuai | – |
| `VoidInvoiceService` | Menolak membatalkan invoice yang punya project. | Ubah | Izinkan, dan buka kunci tahap bila tidak ada invoice aktif lain. |
| `ConfirmPaymentService` | Mengubah SO `draft` ke `open` saat DP lunas. | Ubah | Hapus logika DP; tambah pengecekan penutupan otomatis SO. |
| `CloseOrderService` | Tutup manual, membatalkan project berjalan. | Ubah | Sesuaikan guard tanpa status `draft`; dipakai juga untuk penutupan otomatis. |
| `CreateSalesOrderFromQuotationService` | Mewajibkan tepat satu DP; SO dibuat `draft`. | Ubah | Hapus syarat DP; SO dibuat `open`. |
| `QuotationReadinessService`, `ManageQuotationTermsService` | Mewajibkan tepat satu termin threshold 0%. | Ubah | Ganti dengan aturan threshold antartermin tidak boleh sama. |
| Ubah status tahap | Belum ada. | Baru | Transisi status, catatan wajib, log monitoring, hitung ulang progress, cek termin. |
| Kelola struktur tahap | Belum ada. | Baru | Tambah, hapus, ubah tahap dengan guard bobot 100 dan belum ada termin ditagih. |
| Override tahap terkunci | Belum ada. | Baru | Khusus Owner, wajib alasan, log `override`. |
| Penyelesaian project dan SO | Belum ada. | Baru | Project Completed saat progress 100%; SO Selesai saat semua termin Paid. |
| Buka dan selesaikan kendala | Belum ada. | Baru | Membekukan dan melepas project, mencatat log monitoring. |

### 4.4 Filament

| Objek | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| Resource Project | Belum ada (halaman `CreateOrderProject` lama sudah dihapus). | Baru | Resource `TransProjectHd` dengan tahap, kendala, dan log monitoring. |
| Resource Master Workflow | Ada, tanpa field detail pekerjaan. | Ubah | Tambah `work_detail` di form, detail, tabel. |
| Validasi bobot 100 di Master Workflow | Hanya teks bantuan di form; penolakan terjadi saat project dibuat. | Sesuai | – |
| Halaman View Sales Order | Subjudul "DP lunas."; tidak ada tautan ke project. | Ubah | Hapus teks DP; tambah tombol Buat Project dan tautan ke project. |
| Termin di Quotation | Teks bantuan "Isi 0 untuk termin DP". | Ubah | Sesuaikan teks dan validasi. |
| PDF Quotation | Threshold 0 dicetak sebagai "Down Payment". | Sesuai | Threshold 0 tetap boleh (keputusan 1). |
| `TeknisStatsWidget` | Project aktif, tahap terkendala, rata-rata progress. | Sesuai | – |

### 4.5 Notifikasi, permission, testing

| Objek | Kondisi sekarang | Status | Yang perlu dilakukan |
| --- | --- | --- | --- |
| Email project dibuat | `ProjectCreatedNotification` ke Teknis dan PIC. | Sesuai | – |
| Email termin Ready to Bill | `TermReadyToBillNotification` ke Finance. | Sesuai | – |
| Permission Project | Role Teknis belum punya izin apa pun untuk project. | Baru | Izin resource dan izin aksi (ubah status, kelola tahap, override). |
| E2E resource master | 10 resource lulus. | Sesuai | – |
| E2E `flows/quotation-to-so.spec.ts` | Ditulis untuk alur DP wajib. | Ubah | Sesuaikan dengan alur tanpa DP. |
| E2E Project Konsultan | Belum ada. | Baru | Spec resource dan spec alur. |

## 5. Keputusan

Keputusan berikut dipakai oleh semua task. Semua threshold dalam satu quotation harus unik, termasuk threshold 0%.

| No | Hal | Keputusan |
| --- | --- | --- |
| 1 | Threshold termin 0% | **Tetap boleh** (rentang 0–100). Termin threshold 0 menjadi Ready to Bill saat project dibuat. Tidak lagi wajib ada dan harus unik dalam satu quotation. |
| 2 | Threshold untuk Full Payment | **Tidak diatur khusus.** Marketing mengisi threshold satu termin 100% seperti termin biasa. |
| 3 | Sales Order lama berstatus `draft` | Dipindahkan ke `open` lewat migration data. |
| 4 | `percentage` desimal dan `trigger_type` | Ditunda sampai Support Service. |
| 5 | Log `rework` | Enum disediakan, tanpa aksi khusus di UI. |
| 6 | Kendala project | Tabel baru `trans_project_issue`, berlaku untuk semua tipe project, form tersendiri, lampiran lewat `ms_document`. |
| 7 | Pembekuan saat terkendala | Total: tidak ada tahap yang dapat diubah selama ada kendala terbuka. |
| 8 | Yang boleh menyelesaikan kendala | Role PPIC atau Owner / Super Admin, lewat izin `ResolveIssue:TransProjectHd`. Tidak bergantung pada PIC project dan tidak ada kolom koordinator terpisah. |
| 9 | Status tahap Terkendala | Tetap ada sebagai penanda per tahap, terpisah dari kendala project. |
