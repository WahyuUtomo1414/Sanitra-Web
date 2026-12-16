# Selisih diagram lama vs aplikasi

Daftar perbedaan antara diagram atau dokumen lama dan kode per 5 Desember 2026 (HEAD `d6db602`), diperbarui 9 Desember 2026 (HEAD `0320f1e`). Diagram baru di folder ini selalu digambar **sesuai kode**. Kolom **Keputusan** diisi pemilik project.

Sumber pembanding:

- **SRS**: SRS v2.0 (file v2.1, 11 November 2026) §4.1 dan §4.3.
- **UML-ERD**: `Berkas/UML/Arsip/Sanitra_Flowchart_dan_Usulan_ERD.pdf` (Draft November 2026, sebelum SRS v2).
- **ERD-29**: `Berkas/ERD/Arsip/ERD_Database_Sanitra_2026-11-29.pdf` (penggantinya `Berkas/ERD/ERD_Database_Sanitra_2026-12-09.pdf`).
- **srs.md §3**: penyimpangan yang sudah diputuskan dan dicatat di [../srs.md](../srs.md). Baris dengan rujukan ini hanya untuk konfirmasi.

## 1. ERD

| No | Tabel / bagian | Di dokumen lama | Di aplikasi | Sudah diputuskan? | Keputusan |
| --- | --- | --- | --- | --- | --- |
| E-01 | `trans_project_hd` | SRS: kolom `status_notes` untuk Terkendala | Tidak ada; kendala di tabel `trans_project_issue` | Ya, srs.md §3 no. 1 | |
| E-02 | `trans_project_dt` | SRS: `is_checked` dan `checked_at` | Tanpa `is_checked`: tahap dianggap tercentang bila statusnya `completed`; `checked_at` (date) dan `checked_by` mencatat kapan dan oleh siapa | Belum | |
| E-03 | `ms_project_workflow`, `trans_project_dt`, `trans_project_planning_dt` | SRS dan UML-ERD: `work_detail` bertipe text | JSON berisi daftar poin (array string) | Belum (keputusan teknis di agent-briefing) | |
| E-04 | Tahap bertingkat | SRS dan UML-ERD: tidak ada | `parent_id` di `ms_project_workflow`, `trans_project_planning_dt`, `trans_project_dt` (subtahap Konstruksi) | Belum di SRS (task konstruksi-bertingkat) | |
| E-05 | `trans_project_planning_hd/dt` | SRS: satu planning per project; `start_date`/`end_date` planning wajib. UML-ERD: [OPEN] boleh lebih dari satu planning | Banyak versi (`version`, `revision_reason`, `revised_from_id`); tanggal tahap planning boleh kosong saat draft | Belum | |
| E-06 | `trans_sales_term` | SRS: kolom `trigger_type` (progress / period) | Tidak ada. Support Service memakai threshold 0 dan periode yang menunjuk termin | Belum (srs.md §3 no. 4 menunda, kode tidak pernah menambahkannya) | |
| E-07 | `trans_sales_term` | SRS: tidak ada | Kolom `is_retention` (termin retensi) | Belum | |
| E-08 | Template termin | SRS: tidak ada | Tabel `ms_term_hd`/`ms_term_dt` (kode `TOP`), disalin ke quotation lewat Pakai Template | Belum | |
| E-09 | `ms_item` | SRS: tidak ada | Kolom `project_category` (item dibatasi per alur kerja) | Belum | |
| E-10 | `ms_project_type` | SRS: tidak ada | Kolom `category` (Alur Kerja) | Ya, srs.md §3 no. 5 | |
| E-11 | Master pekerjaan IPAL | SRS: satu tabel `ms_service_task` dengan `frequency` | Dua tabel `ms_service_checklist_hd` (section, grup, `is_single_row`) dan `ms_service_checklist_dt` (tugas); tanpa frekuensi | Sebagian (srs.md §3 no. 8 untuk frekuensi) | |
| E-12 | LKH header | SRS: `trans_service_daily_report` (`period_id`, `work_date`, `operator_id`, `verified_by → ms_employee`) | `trans_service_daily_hd`: ada `contract_id` dan `period_id`, `report_date` unik per kontrak, `verified_by → users`, tambahan `submitted_at`, `rejected_reason`, `rejected_by`, `rejected_at` | Belum | |
| E-13 | LKH detail | SRS: `trans_service_daily_report_dt` (`task_id`, `custom_task_name`, `notes`) | `trans_service_daily_dt`: salinan `section`, `group_name`, `task_name`, urutan; `checklist_dt_id` null untuk Pekerjaan Lain; keterangan di `remarks` | Belum | |
| E-14 | Lampiran LKH | SRS: tabel `trans_service_attachment` | `ms_document` polymorphic (`ref_type = service_daily`) | Belum | |
| E-15 | `trans_service_contract` | SRS: tidak ada supervisor. UML-ERD: `duration_month` | Tambahan `supervisor_employee_id` dan `renewal_reminded_at`; lama kontrak di `period_count` | Belum | |
| E-16 | `trans_service_period` | SRS: `signed_report_path`, periode 30 hari. UML-ERD: `term_id` boleh null | `signed_file_path` + `customer_signer_name`/`customer_signer_position`; periode bulan kalender; `sales_term_id` wajib dan unik | Sebagian (srs.md §3 no. 6 untuk periode bulan) | |
| E-17 | `trans_service_contract_operator` | SRS: sesuai | Sama, ditambah `notes` | Tidak perlu | |
| E-18 | BAST | SRS: lima tabel (`ms_bast_item`, `ms_bast_template`, `ms_bast_template_dt`, `trans_bast_hd`, `trans_bast_dt`), referensi project atau kontrak layanan | Sejak 13 Desember 2026 lima tabel seperti SRS (`trans_bast` dipakai sebagai header). Referensi hanya project Konsultan/Konstruksi; Support Service ditolak. Tambahan jenis BAST Langsung tanpa butir | Ya (13 Desember 2026, [bast.md](../modul/bast.md)) | BAST Support Service di luar ruang lingkup; BAST Langsung dicatat di UAT |
| E-19 | `ms_document.ref_type` | SRS: client / employee | Juga `project_issue` dan `service_daily` | Sebagian (srs.md §3 no. 2 untuk kendala) | |
| E-20 | `trans_project_monitoring` | SRS: `project_dt_id` wajib; `log_type` status / override / rework | `project_dt_id` boleh null; tambah `log_type = planning` | Sebagian (srs.md §3 no. 3) | |
| E-21 | Status `service_contract` | SRS: `active`, `expired`, `renewed` | `active`, `ended` (Berakhir); `extended` dihapus 16 Desember 2026 | Ya | Perpanjangan = quotation dan kontrak baru, jadi `renewed` tidak diperlukan |
| E-22 | Status `service_period` | SRS: `open`, `closed`, `invoiced` | `scheduled` (Terjadwal), `running` (Berjalan), `closed` (Ditutup); status tagih dibaca dari termin | Belum | |
| E-23 | Status LKH | SRS: tipe `daily_report` | Tipe `service_daily`, kode sama | Tidak perlu (nama tipe saja) | |
| E-24 | Status `bast` | SRS: `draft`, `complete`, `signed` | `draft`, `complete` (Lengkap), `signed` | Ya (13 Desember 2026) | |
| E-25 | Status `project` `blocked` | SRS: Terkendala khusus Konstruksi | Berlaku untuk semua tipe, dipicu kendala terbuka | Ya, srs.md §3 no. 1 | |
| E-26 | UML-ERD Support Service | `trans_service_monthly_bast`, `ms_service_checklist_template`, `ms_service_checklist_item` (jenis jawaban, min/max, satuan) | Tidak ada. Bukti periode berupa Laporan Pemeliharaan bertanda tangan di `trans_service_period` | Usang (UML sebelum SRS v2) | |
| E-27 | ERD-29 | Dibuat 29 November | Belum memuat `trans_service_daily_hd.rejected_by` dan `rejected_at` (migration 4 Desember) dan `trans_project_hd.progress_exact` (migration 8 Desember) | Sudah dicetak ulang 9 Desember (`ERD_Database_Sanitra_2026-12-09.pdf`) | |
| E-28 | `trans_project_hd` | SRS: satu kolom `progress_percentage` (integer) | Tambahan `progress_exact` decimal(5,2) untuk tampilan; kolom integer tetap untuk ambang termin | Ya (rekomendasi laporan analisa 6 Desember, dikerjakan 8 Desember) | |

## 2. Use case, activity, state, dan sequence

Pembanding: **UML-K** = `Sanitra_UML_Konsultan.pdf`, **UML-KS** = `Sanitra_UML_Konstruksi.pdf`, **UML-SS** = `Sanitra_UML_Support_Service.pdf`, **UML-ERD** (halaman flowchart), dan **SRS** §4.1.

| No | Bagian | Di dokumen lama | Di aplikasi | Sudah diputuskan? | Keputusan |
| --- | --- | --- | --- | --- | --- |
| A-01 | Alur umum | UML-ERD, UML-K, UML-KS: SO dibuat "Menunggu DP", termin DP wajib, project dibuat setelah DP lunas | Tidak ada DP. SO langsung Berjalan; project bisa dibuat kapan saja dari SO Berjalan; termin ber-threshold 0 langsung Siap Ditagih | Ya (DP dihapus 15 November, catatan di docs/database.md) | |
| A-02 | Aktor | UML lama: "PIC / Teknis" satu aktor, "Owner" | Role terpisah: PPIC menyusun project, tahap, planning, dan menyelesaikan kendala; Teknis melaporkan progres, BAST, kontrak; Owner = Super Admin. Ada role baru Operator dan Supervisor | Belum di SRS (SRS §4.2 hanya Owner, Marketing, Teknis, Finance) | |
| A-03 | Konstruksi | UML-KS: tahap pelaksanaan diubah lewat Ubah Status (On Progress / Terkendala / Completed) | Konstruksi memakai centang Selesai / batal centang; tahap bertingkat; induk mengikuti subtahap | Belum di SRS (task konstruksi-bertingkat) | |
| A-04 | Konstruksi | UML-KS: [OPEN] termin berdasarkan progres atau milestone BAST I | Termin selalu berdasarkan threshold progres; BAST tidak memengaruhi termin | Ya (Penawaran Tambahan: BAST tidak mengubah termin) | |
| A-05 | Konstruksi | UML-KS: S-Curve [CR] | Kurva S, Gantt, grid jadwal, revisi planning, import/unduh Excel, salin planning tersedia | Ya (Penawaran Tambahan no. 1–2) | |
| A-06 | Support Service | UML-SS: konseptual, persetujuan/BAST bulanan [OPEN], invoice bulanan [OPEN] | Tagih di awal: termin Siap Ditagih saat periode mulai (penjadwal 00:10); periode ditutup dengan Laporan Pemeliharaan bertanda tangan; tanpa BAST | Ya, srs.md §3 no. 6–7 | |
| A-07 | Support Service | UML-SS: Supervisor / Customer satu aktor | Supervisor = karyawan Sanitra (role Supervisor) yang memverifikasi LKH; klien hanya menandatangani laporan di luar sistem | Belum | |
| A-08 | Support Service | SRS dan UML-ERD: kontrak Diperpanjang / renewal | Hanya email pengingat ke Marketing (3 bulan sebelum akhir). Status `extended` dihapus 16 Desember 2026; perpanjangan lewat quotation baru | Ya | Perpanjangan = SO dan project baru (10 Desember 2026) |
| A-09 | Kendala | UML lama: Terkendala adalah status tahap | Kendala tercatat terpisah dan membuat project Terkendala (semua tipe); Support Service: Finance (tunggakan) atau Teknis | Sebagian (srs.md §3 no. 1) | |
| A-10 | Tutup SO | UML-ERD: "Owner / Super Admin dapat menutup SO manual (Ditutup)" | Ada, statusnya mengikuti project: Selesai bila project sudah Selesai, selain itu Dibatalkan | Ya | SO ikut project (10 Desember 2026) |
| A-11 | Monitoring | UML-K: Owner "Lihat audit / override" | Override tahap terkunci oleh Super Admin dengan alasan; tercatat di monitoring `log_type = override` | Tidak perlu | |
| A-13 | Akses Teknis | SRS dan UML lama: tidak membedakan perusahaan | Teknis hanya melihat project, kontrak, LKH, dan BAST perusahaannya; operator dan supervisor kontrak dipilih dari perusahaan project | Ya (perubahan 6 Desember) | |
| A-14 | LKH | SRS: LKH boleh diisi mundur | Hanya hari yang sama; Draft lewat tanggal terkunci; hari terlewat tampil di widget Kepatuhan LKH | Ya (keputusan 6 Desember) | |
| A-15 | Login | SRS §3.1: akun nonaktif ditolak | Juga menolak akun tanpa karyawan (kecuali Super Admin) | Ya (rekomendasi L5, 8 Desember) | |
| A-12 | Class diagram | UML lama punya class diagram per tipe | Tidak dibuat ulang; struktur data diwakili ERD | Perlu konfirmasi bila class diagram tetap diperlukan | |

## 3. Temuan

| No | Temuan | Lokasi | Dampak |
| --- | --- | --- | --- |
| T-01 | **Sudah diganti 9 Desember** dengan [database.md](../teknis/database.md); yang lama ada di `docs/riwayat`. Semula: `docs/database.md` basi: masih menyebut tabel Planning dan Support Service belum ada dan `percentage` masih integer | `docs/database.md` paragraf pembuka | Pembaca bisa salah mengira skema |
| T-02 | Kolom `parent_id` tidak punya relasi Eloquent (`parent`/`children`) di `MsProjectWorkflow`, `TransProjectPlanningDt`, `TransProjectDt`; pohon dibangun manual lewat `StageTree` | `app/Models` | Bukan bug; hanya dicatat karena diagram menggambar relasinya dari FK |
| T-03 | `created_by`, `updated_by`, `deleted_by` hanya ber-index, tanpa FK ke `users` | `app/Traits/*TableColumns.php` | Bukan bug; integritas dijaga aplikasi |
| T-04 | **Sudah diperbaiki 5 Desember (`93a8fce`): Tutup SO ikut mengakhiri kontrak Aktif.** Semula: SO Support Service yang ditutup manual membuat project Dibatalkan, tetapi kontrak tetap Aktif. Penjadwal 00:10 tetap mengubah periode berikutnya menjadi Berjalan dan termin menjadi Siap Ditagih (email ke Finance), padahal invoice ditolak karena SO tidak Berjalan | `CloseOrderService` tidak menyentuh kontrak; `ActivateServicePeriodsService` hanya memeriksa status kontrak | Termin "Siap Ditagih" palsu dan email ke Finance |
| T-05 | **Sudah diperbaiki 5 Desember (`6e83081`): kendala terakhir diselesaikan mengecek ulang project Selesai.** Semula: periode terakhir Support Service ditutup saat project Terkendala. Progres 100%, tetapi `CompleteProjectService` dilewati. Saat kendala diselesaikan, project hanya kembali Berjalan dan tidak dicek ulang menjadi Selesai; bila semua termin sudah Lunas, tidak ada aksi lain yang memicu Selesai | `ResolveProjectIssueService` → `ProjectMutation::recordIssueTransition`; `CloseServicePeriodService` tidak memeriksa status project | Project dan SO bisa tertahan Berjalan |
| T-06 | Status `service_contract.extended` (Diperpanjang) diseed tetapi tidak dipakai kode | `ServiceContractStatus`, `StatusSeeder` | Selesai 16 Desember 2026: case dihapus, baris `ms_status` dinonaktifkan saat `StatusSeeder` dijalankan |
