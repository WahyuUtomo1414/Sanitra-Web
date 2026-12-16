# Perapian migration (14 Des 2026)

`database/migrations` dirapikan dari 66 file menjadi 37 file. Sekarang satu file `create_*` berisi tabel final lengkap, dan pasangan header-detail (hd/dt) ada di satu file. Semua migration perubahan (`add_*`, `change_*`, `make_*`, `update_*`) sudah dilebur ke file create tabelnya, dan migration data sudah dihapus.

## Kenapa database lama aman

- Setiap file yang tersisa memakai **nama file yang sama persis** dengan migration create yang sudah tercatat di tabel `migrations`. Tidak ada nama file baru.
- Di database yang sudah jalan (lokal, staging), `php artisan migrate` menjawab *Nothing to migrate*. Baris `migrations` milik file yang dihapus dibiarkan saja dan tidak mengganggu.
- Tabel `migrations` di server mana pun tidak diubah.

Urutan file tetap mengikuti timestamp lama. Bila kolom FK merujuk tabel yang dibuat belakangan, kolomnya dibuat di tabel asal dan FK-nya dipasang di file tabel yang dibuat belakangan:

| Kolom | Kolom dibuat di | FK dipasang di |
| --- | --- | --- |
| `users.employee_id` | `create_users_table` | `create_ms_employee_table` |
| `ms_company.pic_employee_id` | `create_ms_company_table` | `create_ms_employee_table` |
| `trans_project_dt.planning_dt_id` | `create_trans_project_hd_table` | `create_trans_project_planning_hd_table` |
| `trans_bast.template_id` | `create_trans_bast_table` | `create_ms_bast_template_table` |
| `trans_bast_dt.bast_item_id` | `create_trans_bast_table` | `create_ms_bast_template_table` |

## File lama ke file baru

### File yang sekarang berisi lebih dari satu tabel atau perubahan yang dilebur

| File (nama tetap) | Isi sekarang | Dilebur dari (sudah dihapus) |
| --- | --- | --- |
| `0001_01_01_000000_create_users_table` | `users` (+ `avatar`, `employee_id` unik), `password_reset_tokens`, `sessions` | `2026_10_03_140001_add_employee_id_and_avatar_to_users_table` |
| `2026_10_03_140002_create_ms_company_table` | `ms_company` (+ `website`, `address`, `postal_code`, `logo`, `code` unik) | `2026_10_07_184201_add_letterhead_fields_and_unique_code_to_ms_company_table`, `2026_10_15_191959_add_website_to_ms_company_table` |
| `2026_10_03_140003_create_ms_employee_table` | `ms_employee`, FK `ms_company.pic_employee_id` dan `users.employee_id` | `2026_10_03_140004_add_foreign_keys_for_pic_employee_and_user_employee` |
| `2026_10_03_140006_create_ms_project_type_table` | `ms_project_type` (+ `category`) | `2026_11_21_171815_add_category_to_ms_project_type_table` |
| `2026_10_03_140007_create_ms_project_workflow_table` | `ms_project_workflow` (+ `parent_id`, `work_detail`) | `2026_11_15_021931_add_work_detail_to_ms_project_workflow_table`, sebagian `2026_11_29_170945_add_parent_id_to_project_stage_tables` |
| `2026_10_03_140010_create_ms_item_table` | `ms_item` (+ `project_category`) | `2026_11_28_193541_add_project_category_to_ms_item_table` |
| `2026_10_11_163133_create_trans_sales_quotation_hd_table` | `trans_sales_quotation_hd`, `trans_sales_quotation_dt` | `2026_10_11_163134_create_trans_sales_quotation_dt_table` |
| `2026_10_11_163135_create_trans_sales_order_hd_table` | `trans_sales_order_hd` (+ `close_reason`, `close_notes`, tanpa `payment_status_id`), `trans_sales_order_dt` | `2026_10_11_163136_create_trans_sales_order_dt_table`, `2026_10_17_143338_add_close_columns_and_drop_payment_status_to_trans_sales_order_hd` |
| `2026_10_11_163137_create_trans_sales_term_table` | `trans_sales_term` (+ `is_retention`, `percentage` decimal 5,2) | `2026_11_24_205428_add_is_retention_to_trans_sales_term_table`, sebagian `2026_11_24_222330_change_percentage_to_decimal_on_term_tables` |
| `2026_10_11_163138_create_trans_project_hd_table` | `trans_project_hd` (+ `progress_exact`), `trans_project_dt` (+ `parent_id`, `planning_dt_id`, `work_detail`, `checked_at`, `checked_by`, `project_workflow_id` nullable) | `2026_10_11_163139_create_trans_project_dt_table`, `2026_11_15_021932_update_trans_project_dt_for_manual_stages`, `2026_11_21_171941_add_checklist_columns_to_trans_project_dt_table`, `2026_12_08_000340_add_progress_exact_to_trans_project_hd_table`, sebagian `2026_11_29_170945_add_parent_id_to_project_stage_tables` |
| `2026_10_11_163140_create_trans_project_monitoring_table` | `trans_project_monitoring` (`project_dt_id` nullable) | `2026_11_15_021933_make_project_dt_nullable_on_trans_project_monitoring` |
| `2026_10_11_163141_create_trans_sales_invoice_hd_table` | `trans_sales_invoice_hd`, `trans_sales_invoice_dt` (`percentage` decimal 5,2) | `2026_10_11_163142_create_trans_sales_invoice_dt_table`, sebagian `2026_11_24_222330_change_percentage_to_decimal_on_term_tables` |
| `2026_11_15_021934_create_trans_project_issue_table` | `trans_project_issue` (+ `raised_by_role`) | `2026_11_24_222332_add_raised_by_role_to_trans_project_issue_table` |
| `2026_11_15_081901_create_trans_bast_table` | `trans_bast` (+ `template_id`, `document_title`), `trans_bast_dt` | `2026_12_13_142009_create_trans_bast_dt_table` |
| `2026_11_21_232024_create_trans_project_planning_hd_table` | `trans_project_planning_hd` (+ `revision_reason`), `trans_project_planning_dt` (+ `parent_id`, `revised_from_id`), FK `trans_project_dt.planning_dt_id` | `2026_11_21_232025_create_trans_project_planning_dt_table`, `2026_11_21_232026_add_planning_dt_id_to_trans_project_dt_table`, `2026_11_29_175030_add_revision_columns_to_project_planning_tables`, sebagian `2026_11_29_170945_add_parent_id_to_project_stage_tables` |
| `2026_11_24_205427_create_ms_term_table` | `ms_term_hd`, `ms_term_dt` (`percentage` decimal 5,2) | sebagian `2026_11_24_222330_change_percentage_to_decimal_on_term_tables` |
| `2026_11_24_222337_create_trans_service_daily_table` | `trans_service_daily_hd` (+ `rejected_by`, `rejected_at`), `trans_service_daily_dt` | `2026_12_04_235733_add_rejected_by_to_trans_service_daily_hd_table` |
| `2026_12_13_142007_create_ms_bast_template_table` | `ms_bast_item`, `ms_bast_template`, `ms_bast_template_dt`, FK `trans_bast.template_id` dan `trans_bast_dt.bast_item_id` | - |

File create lain tidak berubah.

### Migration data yang dihapus

Database fresh tidak punya data lama, jadi migration ini tidak perlu ada. Di database lama, semuanya sudah jalan.

| File | Isinya dulu |
| --- | --- |
| `2026_11_15_021125_move_draft_sales_orders_to_open` | Memindahkan Sales Order berstatus draft ke open |
| `2026_11_29_170946_convert_construction_points_to_substages` | Mengubah poin pekerjaan Konstruksi menjadi sub-pekerjaan |
| `2026_12_10_230529_move_payment_proofs_to_private_disk` | Memindahkan bukti bayar dari disk public ke disk private |
| `2026_12_13_142705_mark_legacy_draft_bast_complete` | Menandai BAST lama tanpa template yang masih draft menjadi Lengkap |

Isian data kecil di dalam migration perubahan juga ikut hilang, dan semuanya sudah ditangani seeder untuk database fresh: `website` PT Sanitra (`CompanySeeder`), `category` Konsultan pada tipe project (`ProjectSeeder`), `log_type` `status_change` menjadi `status` di monitoring, dan pengisian awal `progress_exact`.

## Bukti skema identik

Skema hasil 66 migration lama dibandingkan dengan 37 migration baru, per kolom (tipe, nullable, default, auto increment, collation), index, unique, dan FK (kolom, tabel rujukan, on update, on delete):

| Database | Hasil |
| --- | --- |
| SQLite sementara | 58 tabel, 0 perbedaan |
| MySQL scratch `sanitra_squash_check` (dibuat lalu dihapus lagi) | 58 tabel, 0 perbedaan |
| MySQL lokal `sanitra` (dibaca saja, tanpa migrate) dibanding hasil baru | 0 perbedaan |

Yang tidak ikut dibandingkan adalah urutan kolom. Di MySQL, satu-satunya beda urutan ada di `ms_company`: dulu `address`, `postal_code`, dan `logo` ditambah di akhir tabel, sekarang letaknya sebelum kolom audit. Di SQLite, migration lama selalu menambah kolom di akhir tabel (SQLite mengabaikan `after()`), jadi urutannya memang berbeda di beberapa tabel. Urutan kolom tidak memengaruhi aplikasi.

Pemeriksaan tambahan:

- Database yang sudah menjalankan 66 migration lama lalu diberi 37 migration baru: *Nothing to migrate*.
- `migrate:reset` di SQLite sementara menghapus semua tabel tanpa error, lalu `migrate` jalan lagi.
- E2E Playwright penuh (`tests/e2e/start-server.sh`, SQLite, port 8011): semua project Chromium hijau (149 lulus, 269 dilewati sesuai `test.skip` per role). Project `webkit-super-admin` menyusul 16 Des 2026 setelah WebKit dipasang: 8 lulus, 3 dilewati sesuai `test.skip` (hanya untuk Chromium).

## Deploy

- Gabungkan perubahan ini setelah migration BAST (`2026_12_13_*`) sudah dideploy dan jalan di staging, supaya `mark_legacy_draft_bast_complete` sempat mengubah data di sana.
- Setelah itu `php artisan migrate` di staging tidak menjalankan apa pun.
- Database production yang dibuat belakangan langsung memakai 37 migration ini.
