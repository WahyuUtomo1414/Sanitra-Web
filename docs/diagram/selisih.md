# Selisih diagram lama vs aplikasi

Daftar perbedaan antara diagram atau dokumen lama dan kode per 5 Desember 2026 (HEAD `d6db602`). Diagram baru di folder ini selalu digambar **sesuai kode**. Kolom **Keputusan** diisi pemilik project.

Sumber pembanding:

- **SRS**: SRS v2.0 (file v2.1, 11 November 2026) §4.1 dan §4.3.
- **UML-ERD**: `Berkas/UML/Sanitra_Flowchart_dan_Usulan_ERD.pdf` (Draft November 2026, sebelum SRS v2).
- **ERD-29**: `Berkas/ERD/ERD_Database_Sanitra_2026-11-29.pdf`.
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
| E-18 | BAST | SRS: lima tabel (`ms_bast_item`, `ms_bast_template`, `ms_bast_template_dt`, `trans_bast_hd`, `trans_bast_dt`), referensi project atau kontrak layanan | Satu tabel `trans_bast`; referensi hanya project Konsultan/Konstruksi, Support Service ditolak | Ya, srs.md §3 baris BAST. **Perlu konfirmasi** karena Penawaran Tambahan no. 6–7 (dibayar) menyebut master butir, template, isian Ya/Tidak, dan BAST untuk kontrak Support Service | |
| E-19 | `ms_document.ref_type` | SRS: client / employee | Juga `project_issue` dan `service_daily` | Sebagian (srs.md §3 no. 2 untuk kendala) | |
| E-20 | `trans_project_monitoring` | SRS: `project_dt_id` wajib; `log_type` status / override / rework | `project_dt_id` boleh null; tambah `log_type = planning` | Sebagian (srs.md §3 no. 3) | |
| E-21 | Status `service_contract` | SRS: `active`, `expired`, `renewed` | `active`, `ended` (Berakhir), `extended` (Diperpanjang) | Belum | |
| E-22 | Status `service_period` | SRS: `open`, `closed`, `invoiced` | `scheduled` (Terjadwal), `running` (Berjalan), `closed` (Ditutup); status tagih dibaca dari termin | Belum | |
| E-23 | Status LKH | SRS: tipe `daily_report` | Tipe `service_daily`, kode sama | Tidak perlu (nama tipe saja) | |
| E-24 | Status `bast` | SRS: `draft`, `complete`, `signed` | `draft`, `signed` | Ikut E-18 | |
| E-25 | Status `project` `blocked` | SRS: Terkendala khusus Konstruksi | Berlaku untuk semua tipe, dipicu kendala terbuka | Ya, srs.md §3 no. 1 | |
| E-26 | UML-ERD Support Service | `trans_service_monthly_bast`, `ms_service_checklist_template`, `ms_service_checklist_item` (jenis jawaban, min/max, satuan) | Tidak ada. Bukti periode berupa Laporan Pemeliharaan bertanda tangan di `trans_service_period` | Usang (UML sebelum SRS v2) | |
| E-27 | ERD-29 | Dibuat 29 November | Belum memuat `trans_service_daily_hd.rejected_by` dan `rejected_at` (migration 4 Desember) | Perlu cetak ulang bila ERD-29 tetap dipakai | |

## 2. Temuan (tidak diperbaiki, hanya dicatat)

| No | Temuan | Lokasi | Dampak |
| --- | --- | --- | --- |
| T-01 | `docs/database.md` basi: masih menyebut tabel Planning dan Support Service belum ada dan `percentage` masih integer | `docs/database.md` paragraf pembuka | Pembaca bisa salah mengira skema |
| T-02 | Kolom `parent_id` tidak punya relasi Eloquent (`parent`/`children`) di `MsProjectWorkflow`, `TransProjectPlanningDt`, `TransProjectDt`; pohon dibangun manual lewat `StageTree` | `app/Models` | Bukan bug; hanya dicatat karena diagram menggambar relasinya dari FK |
| T-03 | `created_by`, `updated_by`, `deleted_by` hanya ber-index, tanpa FK ke `users` | `app/Traits/*TableColumns.php` | Bukan bug; integritas dijaga aplikasi |
