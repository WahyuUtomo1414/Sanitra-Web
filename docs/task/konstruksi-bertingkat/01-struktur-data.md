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

Untuk `MsProjectWorkflow`, `TransProjectPlanningDt`, `TransProjectDt`, tambahkan lewat trait `App\Traits\HasTwoLevelStages` (model mengisi `stageOwnerColumn()`):

- `parent(): BelongsTo`, `children(): HasMany` (urut `sequence`).
- `isParent(): bool` (punya anak aktif), `isLeaf(): bool` (tidak punya anak).
- `scopeRoots()` (`whereNull('parent_id')`), `scopeLeaves()` (baris tanpa anak aktif).
- `effectiveWeight(): float`: tahap tanpa anak = `progress_weight`; tahap berinduk = 0 (bobotnya dibawa anak); anak = `parent->progress_weight / jumlah anak aktif`.
- `displayNumber(): string` → `1`, `1.1`, dihitung dari urutan tahap dan urutan anak dalam induknya. Untuk daftar panjang, pakai `displayNumbers($koleksi)` dan `effectiveWeights($koleksi)` (statis, sekali hitung per koleksi) agar tidak N+1.

Soft delete: anak yang dihapus tidak dihitung sebagai anak aktif.

## 1.3 Aturan 2 level (dijaga service, bukan hanya UI)

Dipakai di paket 02–04. Helper validasi bersama `App\Services\Project\StageTree::assertValidParent($stage, $parent, $category)` (melempar `ValidationException` pada `parent_id`):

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

Hanya tahap dengan **minimal 2 poin** yang dikonversi. Tahap dengan satu poin (BAST I "Serah terima pertama", BAST II "Serah terima akhir") tetap poin teks, karena satu sub-pekerjaan sama saja dengan tahapnya.

Untuk setiap baris tahap yang dikonversi dengan poin `[p1, p2, …]`:

1. Buat anak per poin: `name`/`work_name` = teks poin, `parent_id` = tahap, `progress_weight` = 0, tanggal (planning) = tanggal tahap, `work_detail` = null.
2. Kosongkan `work_detail` tahap.
3. Susun ulang `sequence` datar (anak tepat di bawah induk), memakai angka sementara karena unique juga mengenai baris soft delete; baris terhapus dipindah ke `1.000.000 + id` (sama dengan tab Tahap Pekerjaan).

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

## Hasil (29 November 2026)

- Migration: `2026_11_29_170945_add_parent_id_to_project_stage_tables`, `2026_11_29_170946_convert_construction_points_to_substages`. Sejak 14 Des 2026 kolom `parent_id` dilebur ke file create tabelnya dan migration konversi dihapus; lihat [migration-squash.md](../../teknis/migration-squash.md).
- Diuji pada salinan data di SQLite sementara: master Konstruksi menjadi 11 tahap + 8 sub-pekerjaan (urutan 1–19, total bobot efektif 100), dijalankan dua kali tetap sama; Konsultan dan planning Final PRO/26/11/0004 tidak berubah.
- Seeder sudah memakai struktur baru. Setelah migrate, `db:seed --class=ProjectSeeder` opsional: hanya mengganti nama "Mobilisasi personel/peralatan" menjadi "Personel/Peralatan".
- Tampilan tab Tahap Pekerjaan masih datar sampai paket 02.

## Selesai bila

- Migration dan migration data ditulis; pemilik project menjalankan `migrate`.
- Workflow Konstruksi di MySQL lokal punya 8 sub-pekerjaan; workflow Konsultan tidak berubah (cek jumlah baris dan isi `work_detail` sebelum/sesudah).
- Halaman yang ada tetap terbuka tanpa error (tab Tahap Pekerjaan, Planning, project Konsultan dan Konstruksi).
