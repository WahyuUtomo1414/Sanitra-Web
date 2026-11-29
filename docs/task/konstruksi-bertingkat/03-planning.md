# 03 — Planning Bertingkat

Halaman Planning (`ManageProjectPlanning`) hanya ada untuk Konstruksi, jadi tidak ada risiko ke Konsultan di paket ini.

## 3.1 Salin dari master

`CreateProjectPlanningService` menyalin tahap **dan** sub-pekerjaannya dari workflow tipe project (aktif saja), mempertahankan `parent_id` (dipetakan ke id baris planning baru) dan urutan datar.

## 3.2 Tabel Planning

![Mockup tabel Planning bertingkat](mockup/03-planning-tabel.png)

| Kolom | Tahap dengan sub-pekerjaan | Tahap tanpa sub-pekerjaan / sub-pekerjaan |
| --- | --- | --- |
| No | `1` | `1.1` / `3` |
| Nama Tahap | nama + catatan | nama |
| Bobot | input | otomatis (sub) / input (tahap) |
| Mulai, Selesai | otomatis min–max anak, tidak bisa diisi | input |
| Durasi | dari min–max | dari tanggal sendiri |
| Detail | jumlah sub-pekerjaan | poin teks |

Rangkuman: Total bobot (dari tahap), Rentang jadwal (dari daun), jumlah tahap dan sub-pekerjaan.

## 3.3 Aksi dan service

`SaveProjectPlanningService`:

| Method | Perubahan |
| --- | --- |
| `saveStage()` | Terima `parent_id` opsional; validasi 01 §1.3; sub-pekerjaan `progress_weight` = 0; tanggal tahap berinduk diabaikan (dihitung). |
| `deleteStage()` | Hapus tahap = hapus juga anaknya (soft delete), lalu `resequence`. |
| `reorderStages()` | Anak ikut induk; anak hanya di dalam induknya. |
| `fillEmptyDates()` | Hanya untuk **daun**, berurutan seperti sekarang (mulai = sehari setelah daun sebelumnya selesai). |
| `suggestedStartDate()` | Berdasarkan daun sebelumnya. |

Modal Tambah/Ubah:

![Mockup modal Tambah Sub-pekerjaan](mockup/03-planning-modal-sub.png)

- Tambah Tahap (header) dan **Tambah Sub-pekerjaan** (baris tahap).
- Field tanggal dan preset tanggal (`DatePickerWithPresets`) hanya untuk daun.
- Bobot hanya untuk tahap; helper text "Total bobot tahap lain: …".

## 3.4 Finalisasi

`FinalizeProjectPlanningService`:

1. Validasi: total bobot tahap = 100; **setiap daun** punya tanggal (pesan rentang seperti sekarang, mis. "Tahap 1.1–3 belum punya tanggal."); tanggal di dalam periode project.
2. Salin ke `trans_project_dt` dengan `parent_id` terpetakan, `planning_dt_id`, urutan datar, `progress_weight` (tahap) / 0 (sub), tanggal daun; tanggal tahap berinduk = min–max anak.

## Selesai bila

- Project Konstruksi baru: planning terisi tahap + sub-pekerjaan dari master.
- Tambah/ubah/hapus/urutkan sub-pekerjaan, Isi Tanggal Kosong, dan finalisasi berjalan; tahap pelaksanaan terbentuk bertingkat.
- Planning Draft lama yang sudah dikonversi (01 §1.4) bisa difinalisasi.
