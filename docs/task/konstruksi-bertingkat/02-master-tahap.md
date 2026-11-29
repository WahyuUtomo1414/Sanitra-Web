# 02 — Master Tahap Pekerjaan Bertingkat

Tab **Tahap Pekerjaan** di halaman Tipe Project (`WorkflowsRelationManager`). Konsultan tetap memakai tampilan datar yang ada sekarang.

![Mockup tab Tahap Pekerjaan bertingkat](mockup/02-master-tahap.png)

## 2.1 Tampilan per alur kerja

| Alur kerja | Tampilan |
| --- | --- |
| Konsultan | Tidak berubah: tabel datar, poin teks, seret urutan, rangkuman, modal Lihat. |
| Konstruksi | Tabel bertingkat (2.2). |
| Support Service | Tab tetap disembunyikan. |

Implementasi disarankan: cabang di `WorkflowsRelationManager` berdasarkan `$this->getOwnerRecord()->category`, atau relation manager kedua (`ConstructionWorkflowsRelationManager`) yang didaftarkan bersama dan masing-masing memakai `canViewForRecord()` per alur kerja. Pilih yang paling sedikit menyentuh jalur Konsultan.

## 2.2 Tabel bertingkat (Konstruksi)

Kolom:

| Kolom | Tahap | Sub-pekerjaan |
| --- | --- | --- |
| No | `1` | `1.1` (diindentasi) |
| Nama | Nama tahap + deskripsi | Nama sub-pekerjaan |
| Bobot | Input, mis. `5%` | Otomatis, abu-abu, mis. `2,5%` |
| Detail | Jumlah sub-pekerjaan, mis. "2 sub-pekerjaan" | Poin teks (bila ada) |
| Aktif | ikon | ikon |

- Sub-pekerjaan bisa disembunyikan lewat filter **Sembunyikan sub-pekerjaan** (pengganti lipat/buka per baris; tabel Filament tidak punya baris lipat yang bisa diseret).
- Rangkuman: jumlah tahap, jumlah sub-pekerjaan, total bobot (harus 100%), jumlah aktif.

## 2.3 Aksi

| Aksi | Pada | Isi modal |
| --- | --- | --- |
| Tambah Tahap | header | Nama, Bobot, Aktif, Deskripsi (tanpa poin; poin diganti sub-pekerjaan) |
| Tambah Sub-pekerjaan | baris tahap | Nama, Aktif, Poin teks (repeater opsional) |
| Ubah | semua baris | Sesuai jenis baris; bobot hanya di tahap |
| Lihat | semua baris | Modal 2 kolom (aturan UI handover §2) |
| Hapus | semua baris | Tahap yang punya sub-pekerjaan: konfirmasi "Sub-pekerjaan ikut terhapus" |

## 2.4 Urutan

- Seret tahap: anak ikut pindah bersama induknya.
- Seret sub-pekerjaan: hanya di dalam tahapnya. Seret ke tahap lain tidak didukung (pakai Ubah → pilih tahap induk bila perlu, opsional).
- Tetap memakai `reorderTable` + `resequence` urutan datar (01 §1.1).

## 2.5 Validasi

- Total bobot tahap aktif = 100 sebelum tipe dipakai (aturan lama BR-03, dihitung dari tahap saja).
- Aturan 2 level dari 01 §1.3.

## Hasil (29 November 2026)

- `ConstructionWorkflowsRelationManager` baru, tampil hanya untuk tipe Konstruksi. `WorkflowsRelationManager` (Konsultan) hanya berubah di `canViewForRecord` (tidak tampil untuk Konstruksi).
- Tambah Tahap tanpa kolom urutan: baris baru selalu di paling bawah, lalu diseret. Tambah Sub (aksi baris tahap) menaruh sub-pekerjaan di akhir tahapnya; validasi lewat `StageTree::assertValidParent`.
- Seret: tahap membawa sub-pekerjaannya; sub-pekerjaan hanya berpindah di dalam tahapnya. Hapus tahap ikut menghapus sub-pekerjaannya.
- Bobot efektif dihitung dari baris aktif saja (sub-pekerjaan nonaktif tidak ikut membagi).
- Dicek di browser (MySQL lokal): 11 tahap + 8 sub, rangkuman "11 tahap, 8 sub-pekerjaan · Total 100% · Aktif 19 dari 19"; seret lalu dikembalikan; tambah sub uji (bobot jadi 1,67%) lalu dihapus dan dibersihkan; modal Lihat/Ubah sub-pekerjaan; tipe Konsultan tetap memakai tabel datar.

## Selesai bila

- Tipe Konstruksi menampilkan 11 tahap dengan 8 sub-pekerjaan, bisa ditambah/ubah/hapus/urutkan.
- Tipe Konsultan tampil dan berperilaku persis seperti sebelum paket ini (cek tambah, ubah, seret, hapus, rangkuman).
