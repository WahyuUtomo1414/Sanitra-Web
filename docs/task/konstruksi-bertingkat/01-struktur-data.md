# 01 — Struktur Data

Fondasi untuk semua paket berikutnya. Tidak ada perubahan UI di paket ini kecuali yang perlu agar halaman lama tidak rusak.

## 1.1 Migration `parent_id`

Satu migration menambah kolom ke tiga tabel:

| Tabel | Kolom baru | Keterangan |
| --- | --- | --- |
| `ms_project_workflow` | `parent_id` bigint unsigned nullable, FK ke `ms_project_workflow.id`, `nullOnDelete` | Sub-pekerjaan template |
| `trans_project_planning_dt` | `parent_id` nullable, FK ke `trans_project_planning_dt.id`, `cascadeOnDelete` | Sub-pekerjaan planning |
| `trans_project_dt` | `parent_id` nullable, FK ke `trans_project_dt.id`, `restrictOnDelete` | Sub-pekerjaan pelaksanaan |

Tidak ada kolom lain yang berubah:

- `progress_weight` sub-pekerjaan disimpan **0**. Bobot efektifnya dihitung (K3). Validasi bobot 1–100 hanya berlaku untuk tahap.
- `sequence` tetap **urutan global datar** per pemilik dan unique yang ada tidak diubah (`(type_id, sequence)`, `(planning_hd_id, sequence)`, `(project_hd_id, sequence)`). Anak selalu tepat di bawah induknya: Mobilisasi 1, Personel 2, Peralatan 3, Persiapan 4, …. Nomor tampilan `1`, `1.1`, `1.2`, `2` dihitung saat ditampilkan.
  - Alasan: unique `(…, parent_id, sequence)` tidak menjaga tahap level 1 karena MySQL menganggap `NULL` selalu berbeda; urutan datar juga membuat `resequence()` dan seret-urutan yang sudah ada tetap berlaku.
- `work_detail` (JSON poin) tetap ada. Untuk Konstruksi dipakai sebagai poin teks level 3 (K7).

`down()` menghapus FK dan kolom. Jangan menjalankan `migrate:rollback` di MySQL lokal; perintah `migrate` dijalankan pemilik project.

## 1.2 Model

Untuk `MsProjectWorkflow`, `TransProjectPlanningDt`, `TransProjectDt`, tambahkan (sebaiknya lewat satu trait, mis. `App\Models\Concerns\HasTwoLevelStages`):

- `parent(): BelongsTo`, `children(): HasMany` (urut `sequence`).
- `isParent(): bool` (punya anak aktif), `isLeaf(): bool` (tidak punya anak).
- `scopeRoots()` (`whereNull('parent_id')`), `scopeLeaves()` (baris tanpa anak aktif).
- `effectiveWeight(): float`: tahap tanpa anak = `progress_weight`; tahap berinduk = 0 (bobotnya dibawa anak); anak = `parent->progress_weight / jumlah anak aktif`.
- `displayNumber(): string` → `1`, `1.1`, dihitung dari urutan tahap dan urutan anak dalam induknya. Untuk daftar panjang, hitung sekali per koleksi (helper statis yang menerima koleksi terurut) agar tidak N+1.

Soft delete: anak yang dihapus tidak dihitung sebagai anak aktif.

## 1.3 Aturan 2 level (dijaga service, bukan hanya UI)

Dipakai di paket 02–04. Satu helper validasi bersama, mis. `App\Services\Project\StageTree::assertValidParent($parent, $category)`:

1. `parent_id` hanya boleh bila alur kerja **Konstruksi**; selain itu tolak dengan pesan "Sub-pekerjaan hanya untuk alur kerja Konstruksi." (K1).
2. Induk harus milik pemilik yang sama (tipe/planning/project yang sama).
3. Induk harus level 1 (`parent_id` induk kosong) (K2).
4. Tahap yang sudah punya anak tidak bisa dijadikan anak.

## 1.4 Migrasi data poin → sub-pekerjaan (hanya Konstruksi, K8)

Migration data terpisah setelah 1.1, mis. `..._convert_construction_points_to_substages.php`:

| Sumber | Dikonversi? |
| --- | --- |
| `ms_project_workflow` milik tipe `category = konstruksi` | Ya |
| `trans_project_planning_dt` planning **Draft** milik project Konstruksi | Ya |
| `trans_project_planning_dt` planning **Final** | Tidak (baseline jangan diubah) |
| `trans_project_dt` | Tidak (pelaksanaan berjalan; realisasinya sudah dicentang per tahap) |
| Apa pun milik Konsultan | **Tidak** |

Untuk setiap baris tahap yang dikonversi dengan poin `[p1, p2, …]`:

1. Buat anak per poin: `name`/`work_name` = teks poin, `parent_id` = tahap, `progress_weight` = 0, tanggal (planning) = tanggal tahap, `work_detail` = null.
2. Kosongkan `work_detail` tahap.
3. Susun ulang `sequence` datar (anak tepat di bawah induk), memakai pola angka sementara seperti `SaveProjectPlanningService::resequence()` karena unique juga mengenai baris soft delete.

Migration harus idempoten (lewati tahap yang sudah punya anak) dan berjalan dalam transaksi. Kolom audit (`created_by`) diisi dari `created_by` tahap induknya karena migration tidak punya user login.

## 1.5 Seeder

`ProjectSeeder` (workflow Konstruksi) memakai struktur baru:

| No | Tahap | Bobot | Sub-pekerjaan |
| --- | --- | --- | --- |
| 1 | Mobilisasi | 5 | Personel; Peralatan |
| 2 | Persiapan | 5 | Pembuatan bedeng; Pembuatan penutup proyek |
| 3 | Galian Tanah | 10 | — |
| 4 | Bekisting & Pembesian | 15 | — |
| 5 | Coring | 5 | — |
| 6 | Instalasi MEP | 20 | — |
| 7 | Finishing | 15 | Plester; Aci; Cat / water proofing; Pemasangan manhole |
| 8 | Test & Commissioning | 10 | — |
| 9 | BAST I | 5 | — |
| 10 | Masa Pemeliharaan | 5 | — |
| 11 | BAST II | 5 | — |

Workflow Konsultan di seeder tidak diubah.

## Selesai bila

- Migration dan migration data ditulis; pemilik project menjalankan `migrate`.
- Workflow Konstruksi di MySQL lokal punya 8 sub-pekerjaan; workflow Konsultan tidak berubah (cek jumlah baris dan isi `work_detail` sebelum/sesudah).
- Halaman yang ada tetap terbuka tanpa error (tab Tahap Pekerjaan, Planning, project Konsultan dan Konstruksi).
