# Task — Tahap Bertingkat Konstruksi (2 level)

**Branch:** `feat/konstruksi-tahap-bertingkat` (dari `feat/konstruksi`) · **Dibuat:** 29 November 2026 · **Acuan bisnis:** catatan klien "Work flow konstruksi" (`Berkas/Draft/Work flow konstruksi_261109_120300.pdf`), [bisnis-type/konstruksi.md](../../riwayat/bisnis-type/konstruksi.md) · **Aturan umum:** [task/README.md](../README.md), [handover.md](../../riwayat/handover.md)

## Latar belakang

Sekarang setiap tahap Konstruksi punya "Detail Pekerjaan" berupa daftar poin teks (kolom JSON `work_detail`). Poin itu tidak punya jadwal, bobot, atau status, sehingga:

- progres hanya bisa dicentang per tahap (Mobilisasi 0% walau personel sudah datang);
- Gantt hanya bisa menggambar satu bar per tahap;
- detail yang makin banyak tidak bisa dipantau.

Catatan klien menulis tahap dengan sub-pekerjaan di bawahnya (Mobilisasi → personel, peralatan; Persiapan → pembuatan bedeng, pembuatan penutup proyek; Finishing → plester, aci, cat/water proofing, pemasangan manhole). Paket ini menjadikan sub-pekerjaan itu baris sungguhan.

## Keputusan (disetujui pemilik project, 29 November 2026)

| No | Keputusan |
| --- | --- |
| K1 | Hanya **Konstruksi** yang bertingkat. **Konsultan tetap datar** dan alurnya tidak diubah; sudah diuji berulang kali. Support Service tidak memakai tahap. |
| K2 | Maksimal **2 level**: tahap (No 1, 2, 3) dan sub-pekerjaan (No 1.1, 1.2). Sub-pekerjaan tidak boleh punya anak. |
| K3 | Bobot diisi **hanya di tahap**; total bobot tahap = 100 seperti sekarang. Bobot sub-pekerjaan **dihitung otomatis** = bobot tahap ÷ jumlah sub-pekerjaannya, **tidak disimpan** (dihitung saat dibaca) agar tidak ada selisih pembulatan. |
| K4 | Tanggal diisi di sub-pekerjaan; tanggal tahap yang punya sub-pekerjaan = paling awal s.d. paling akhir anaknya (otomatis). Tahap tanpa sub-pekerjaan diisi langsung seperti sekarang. |
| K5 | Realisasi dicentang di **baris daun** (sub-pekerjaan, atau tahap tanpa sub-pekerjaan). Tahap otomatis Selesai bila semua anaknya selesai, dan kembali belum selesai bila salah satu dibatalkan. |
| K6 | Progres project tetap bilangan bulat, **dibulatkan ke bawah** (22,5 → 22) supaya termin tidak siap tagih sebelum waktunya. Kurva S memakai desimal. |
| K7 | Level 3 (1.1.1) tidak dibuat sebagai baris. Bila perlu, sub-pekerjaan boleh punya **poin teks** (`work_detail`, repeater "Tambah Poin" yang sudah ada). |
| K8 | Poin teks lama milik tipe **Konstruksi** dimigrasikan menjadi sub-pekerjaan (tahap dengan minimal 2 poin; satu poin tetap teks). Poin milik **Konsultan** tidak disentuh. |
| K9 | Centang realisasi memakai **checkbox di kolom paling kanan** (menempel saat digulir; bukan tombol aksi, bukan radio). Klik membuka modal tanggal selesai / alasan batal; checkbox tahap induk hanya penanda otomatis. Semua penolakan tampil sebagai **alert** (paket 04 §4.2). |
| K10 | Baris yang sudah masuk invoice terkunci; Lunas terkunci permanen (aturan yang sudah berjalan), kini ditampilkan di kolom Tagihan dan dijelaskan lewat alert. |
| K11 | Grid jadwal punya judul bulan, minggu, dan **tanggal per hari**, kolom Mulai/Selesai yang bisa diketik, serta baris Σ rencana per minggu dan kumulatif (paket 06 §6.1). |

## Cara memisahkan Konsultan dan Konstruksi (tabel sama)

Pembedanya `ms_project_type.category` (`ProjectCategory`), dibaca lewat `$project->isConstruction()` / `$type->category`. Dipakai di empat lapis:

1. **Data:** `parent_id` selalu kosong untuk Konsultan. Service menolak sub-pekerjaan pada tipe/project bukan Konstruksi.
2. **Migrasi data:** hanya baris milik tipe Konstruksi.
3. **Service bersama** (`RecalculateProjectProgressService`, `CreateProjectStagesService`): cabang eksplisit per alur kerja. Jalur Konsultan memakai kode lama apa adanya.
4. **UI:** relation manager tahap Konstruksi dipisah dari milik Konsultan (paket 04). Tab Konsultan tidak diubah.

## Mockup

Gambar rincian ada di [mockup/](mockup/) dan ditautkan dari tiap paket. Sumbernya `mockup/build.py` (HTML statis); perbarui gambar dengan `python3 build.py && ./render.sh` dari folder itu (butuh Google Chrome).

| Gambar | Paket |
| --- | --- |
| `02-master-tahap.png` | 02 |
| `03-planning-tabel.png`, `03-planning-modal-sub.png` | 03 |
| `04-pelaksanaan-centang.png`, `04-modal-tandai-selesai.png`, `04-alert-centang.png` | 04 |
| `05-project-gantt.png` | 05 |
| `06-planning-grid-seret.png` | 06 |
| `08-planning-gantt-terpadu.png` (dirender Playwright, bukan `render.sh`) | 08 |

## Urutan paket

Paket 01–04 dikerjakan **berurutan dalam satu rangkaian**; jangan berhenti di tengah (struktur bertingkat tanpa progres bertingkat membuat alur Konstruksi setengah jadi).

| No | File | Isi | Status |
| --- | --- | --- | --- |
| 01 | [01-struktur-data.md](01-struktur-data.md) | Migration `parent_id`, model, migrasi poin → sub-pekerjaan, seeder | Selesai (migrate sudah dijalankan) |
| 02 | [02-master-tahap.md](02-master-tahap.md) | Tab Tahap Pekerjaan bertingkat di Tipe Project (Konstruksi) | Selesai |
| 03 | [03-planning.md](03-planning.md) | Planning Draft bertingkat, finalisasi | Selesai, tampilan Draft belum dicek di browser |
| 04 | [04-pelaksanaan-progres.md](04-pelaksanaan-progres.md) | Centang daun, progres, Kurva S, tab tahap Konstruksi tersendiri | Selesai |
| 05 | [05-gantt-ringkasan.md](05-gantt-ringkasan.md) | Gantt dan kartu ringkasan di halaman project | Selesai |
| 06 | [06-kemudahan-input.md](06-kemudahan-input.md) | Grid seret, revisi planning, import/unduh Excel, salin planning | Selesai, revisi menunggu `migrate` |
| 07 | [07-penutup.md](07-penutup.md) | Docs, ERD, uji regresi Konsultan, E2E | Belum |
| 08 | [08-planning-gantt-terpadu.md](08-planning-gantt-terpadu.md) | Planning dan Gantt satu card, Gantt diperbesar, geser tanpa kalender, menu ⋯, hapus Susun Jadwal Otomatis, data uji E2E ringkas | Selesai (30 Nov 2026) |

## Yang dijalankan pemilik project

- `php artisan migrate` di MySQL lokal setelah paket 01 dan setelah paket 06 (kolom revisi). Agent tidak menjalankan migrate.
- Izin menjalankan E2E (paket 07).

## Pertanyaan terbuka

1. **Bobot master Konsultan berbeda dengan catatan klien.** Master sekarang: Pembentukan Tim 5%, Pengumpulan Data/Pemberkasan 10%, Public Hearing 10%, Penyusunan Draf 20%, Pemeriksaan Draf 10%, Submit ke Dinas 10%, Pemeriksaan Administrasi 10%, Sidang 10%, Perbaikan 10%, Selesai/Penyerahan Akhir 5%. Catatan klien: Pembentukan Tim **tanpa bobot** (di luar "Proses"), dan sembilan proses berbobot 10/10/20/10/10/10/10/10/**10**. Belum diubah karena di luar paket ini dan Konsultan tidak boleh tersentuh; ubah lewat tab Tahap Pekerjaan bila pemilik project setuju (tidak memengaruhi project yang sudah berjalan).
2. Cakupan paket 06 (revisi planning dan import Excel) terhadap kontrak Penawaran Tambahan.
