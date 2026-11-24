# Support Service

**Status:** dikerjakan 24 November 2026 di branch `feat/support-service` (task 00–08). Q1–Q6 memakai jawaban bawaan di [00-prasyarat.md](00-prasyarat.md). Migration dan seeder belum dijalankan di MySQL lokal.

**Acuan:** SRS v2.0 §3.8 (alur makro), template Excel dari Sanitra di `Berkas/Draft/` (`Lembar Kerja Harian (1).xlsx`, `Laporan Pemeliharaan IPAL (1).xlsx`). Rincian tabel ada di [01-tabel.md](01-tabel.md).

## 1. Ringkasan alur

Support Service adalah pemeliharaan IPAL selama masa kontrak, minimal 12 bulan.

1. Quotation dan SO seperti biasa. Termin disusun sebagai termin bulanan, satu termin per periode.
2. Teknis membuat **kontrak layanan** dari project Support Service: lokasi, Full Service (setiap hari) atau Half Service (3 hari per minggu), masa pelaksanaan (mulai tanggal 1), operator lapangan.
3. Sistem membuat **semua periode bulanan sekaligus** dengan status Terjadwal; setiap periode terhubung ke satu termin.
4. **Tanggal 1 setiap bulan** (job harian): periode bulan itu menjadi Berjalan dan **termin-nya langsung Siap Ditagih** (tagih di awal). Finance menerbitkan invoice lewat alur biasa.
5. Operator mengisi **Lembar Kerja Harian (LKH)** pada setiap hari layanan, lalu Supervisor memverifikasi atau menolak. Layanan tetap berjalan walau invoice bulan itu **belum dibayar** (ditampilkan sebagai badge).
6. Akhir bulan: sistem menyusun **Laporan Pemeliharaan** dari LKH terverifikasi, dicetak ke PDF, ditandatangani Operator, Supervisor, dan Pelanggan. Teknis mengunggah laporan bertanda tangan dan **menutup periode**.
7. **Tunggakan**: bila pembayaran menunggak (jumlah bulan diputuskan Finance), Finance membuat **project issue**. Project menjadi Terkendala dan **layanan ditangguhkan** (LKH tidak bisa diisi). Issue diselesaikan oleh role yang membuatnya.
8. Progres project = periode ditutup ÷ total periode. Tiga bulan sebelum kontrak berakhir, Marketing menerima pengingat perpanjangan.

## 2. Keputusan

| No | Keputusan | Alasan |
| --- | --- | --- |
| 1 | **Daftar pekerjaan mengikuti Excel Lembar Kerja Harian.** Excel Laporan Pemeliharaan hanya contoh tata letak (judul, lokasi, kolom tanggal, kolom tanda tangan); isi dan pengelompokannya tidak dipakai. | Arahan pelanggan Sanitra (24 November 2026): laporan bulanan mengikuti harian. |
| 2 | Master daftar pekerjaan berbentuk **HD (grup) + DT (pekerjaan)**, satu daftar untuk semua kontrak. | Sesuai struktur Excel: Bagian → Grup → Pekerjaan. SRS: lokasi dengan daftar pekerjaan berbeda adalah Change Request. |
| 3 | LKH berbentuk **HD (satu lembar per kontrak per tanggal) + DT (satu baris per pekerjaan)**. DT menyalin nama grup dan pekerjaan dari master. | Master boleh diubah tanpa mengubah LKH lama. |
| 4 | **Laporan Pemeliharaan tidak punya tabel isi.** Disusun saat dicetak dari DT LKH terverifikasi dalam satu periode. Yang disimpan hanya header periode (status, termin, file bertanda tangan, penutupan). | Satu sumber data; tidak ada salinan yang bisa selisih. LKH dikunci setelah periode ditutup, bukti final = PDF bertanda tangan. |
| 5 | Bulan dan customer **tidak disimpan** di LKH. Bulan dari periode, customer dari kontrak → project → client. | Hindari data ganda. |
| 6 | Foto dan lampiran LKH memakai `ms_document` (`ref_type` = `service_daily`). Tabel `trans_service_attachment` SRS tidak dibuat. | Mekanisme dokumen yang sudah ada. |
| 7 | Tidak ada kolom frekuensi (harian/mingguan/bulanan). Semua pekerjaan tampil setiap hari; yang tidak dikerjakan diisi B. | Laporan mengikuti harian, jadi pengelompokan per frekuensi tidak dipakai. Bisa ditambah kolom `frequency` di master DT bila kelak diminta. |
| 8 | Periode mengikuti **bulan kalender**. Tanggal kontrak boleh di tengah bulan, tetapi **pelaksanaan wajib mulai tanggal 1** dan berakhir di akhir bulan; setiap periode tanggal 1 sampai 28–31. Tidak ada periode pendek atau prorata. | Keputusan pemilik project 24 November 2026 (SRS menyebut 30 hari; alur makro tetap sama). |
| 9 | LKH dibuat sebagai **halaman khusus mobile-first** (bukan form repeater bawaan). | Dipakai operator lapangan lewat HP: 25 baris × kondisi × status harus nyaman ditekan jari. |
| 10 | Masa kontrak **minimal 1 tahun (12 bulan)**, boleh lebih. **Pengingat perpanjangan otomatis 3 bulan sebelum kontrak berakhir** ke semua user Marketing (email + notifikasi panel), sekali per kontrak. | Keputusan pemilik project 24 November 2026. Perpanjangan dibuat lewat quotation dan SO baru (SRS). |
| 11 | **Tagih di awal periode.** Tanggal 1 termin periode Siap Ditagih; laporan bertanda tangan hanya syarat menutup periode, bukan syarat menagih. | Keputusan pemilik project 24 November 2026. Berbeda dari SRS §3.8 (laporan bertanda tangan sebagai dasar penagihan); dicatat di `srs.md` §3. |
| 12 | Semua periode dibuat saat kontrak dibuat (status **Terjadwal**), diaktifkan per bulan oleh job harian. | Termin SO sudah lengkap sejak awal; jadwal setahun terlihat; tidak ada periode yang hilang bila job terlewat sehari. |
| 13 | **Belum bayar tetap dilayani.** Status bayar tidak disimpan di periode; dibaca dari invoice termin periode (Belum Dibayar / Lunas). | Hindari data ganda. |
| 14 | **Tunggakan ditangani manual oleh Finance lewat project issue** (tidak ada hitungan otomatis 3 bulan; bisa 2 atau 4 bulan sesuai penilaian Finance). Selama ada issue terbuka, project Terkendala dan layanan ditangguhkan: LKH tidak bisa dibuat atau dikirim. | Keputusan pemilik project 24 November 2026. |
| 15 | Selama ditangguhkan, **termin tetap ditagih** (tanggal 1 tetap Siap Ditagih) dan wajib dibayar; periode tetap ada dengan laporan kosong. Bulan yang ditangguhkan **hangus** (masa kontrak tidak diperpanjang). | Keputusan sementara pemilik project; akan dikonfirmasi ke pelanggan. |
| 16 | Project issue Support Service boleh dibuat oleh **Finance** (tunggakan) atau **Teknis** (kendala lapangan). Issue hanya bisa diselesaikan oleh **role yang sama dengan pembuatnya** (Super Admin tetap bisa). | Keputusan pemilik project 24 November 2026. |

## 3. Pertanyaan terbuka

| No | Pertanyaan | Dampak |
| --- | --- | --- |
| 1 | Termin bulanan 100 ÷ 12 = 8,33%, sedangkan `trans_sales_term.percentage` bilangan bulat (penyimpangan SRS no. 4). Ubah ke desimal, atau termin Support Service berbasis nominal? | Perubahan kolom `trans_sales_term`. |
| 2 | Operator lapangan dan Supervisor: role baru di `RoleSeeder`? Operator harus punya akun user (`users.employee_id`) agar bisa mengisi LKH. | Permission dan akun. |
| 3 | Boleh mengisi LKH untuk tanggal lampau (lupa mengisi), dan sampai berapa hari? | Validasi tanggal LKH. |
| 4 | Siapa yang tercetak di "Diperiksa oleh": Supervisor tetap per kontrak (rancangan ini) atau pengguna yang memverifikasi? | Kolom `supervisor_employee_id` di kontrak. |
| 5 | Periode yang ditangguhkan: tetap ditagih dengan laporan kosong (sementara). Pemilik project akan menanyakan ke pelanggan. Juga: apakah periode itu perlu laporan bertanda tangan untuk ditutup? | Aturan tagih dan tutup periode saat hold. |
| 6 | Aturan "issue diselesaikan role pembuatnya" hanya untuk Support Service, atau berlaku juga untuk Konsultan dan Konstruksi? Saat ini Teknis/PPIC membuat issue dan PPIC menyelesaikan. | `ResolveProjectIssueService`, permission. |

## 4. Tampilan LKH untuk operator (mobile)

LKH diisi operator lapangan dari HP, jadi tidak memakai form/repeater bawaan Filament:

- Halaman khusus "Isi LKH Hari Ini": kontrak dan tanggal terisi otomatis, langsung ke daftar pekerjaan.
- Satu kartu per grup (Bak Influent, Blower, ...), bisa dilipat. Setiap pekerjaan punya tombol besar **N / K / R** dan **S / B** (segmented button, bukan dropdown).
- Tombol cepat "Semua Normal & Sudah" per grup atau seluruh lembar, lalu operator cukup mengubah yang berbeda.
- Kolom Keterangan hanya muncul bila K atau R, atau untuk pekerjaan yang butuh nilai ukur (pH, debit, hasil lab).
- Unggah foto langsung dari kamera HP.
- Simpan otomatis sebagai Draft; tombol **Kirim** menempel di bawah layar dan menunjukkan berapa baris yang belum diisi.
- Menu operator dibuat ringkas (hanya LKH miliknya); halaman verifikasi Supervisor dan laporan tetap tampilan desktop biasa.

## 5. Paket kerja

Kerjakan berurutan. Item yang bergantung pada pertanyaan terbuka ditandai **[Q1]**–**[Q6]**.

| File | Isi |
| --- | --- |
| [00-prasyarat.md](00-prasyarat.md) | Pertanyaan terbuka dan bawaannya, dasar yang dipakai ulang, pemeriksaan awal |
| [01-tabel.md](01-tabel.md) | Rancangan semua tabel (acuan) |
| [02-model-migration.md](02-model-migration.md) | Enum, migration, model, seeder (master daftar pekerjaan, status) |
| [03-service-flow.md](03-service-flow.md) | Kontrak, aktivasi periode (tagih di awal), LKH, tutup periode, issue dan hold, pengingat |
| [04-filament-resource.md](04-filament-resource.md) | Master Daftar Pekerjaan, Kontrak, Periode, LKH desktop dan verifikasi, penyesuaian project/quotation |
| [05-lkh-mobile.md](05-lkh-mobile.md) | Halaman Isi LKH untuk operator (mobile) |
| [06-laporan-pdf.md](06-laporan-pdf.md) | Laporan Pemeliharaan PDF per periode |
| [07-permission-notifikasi-job.md](07-permission-notifikasi-job.md) | Role Operator/Supervisor, matriks izin, notifikasi, job terjadwal, dashboard |
| [08-testing-e2e.md](08-testing-e2e.md) | Spec Playwright master, alur positif/negatif, hold, akses role, pengingat |

- [x] Rancangan tabel
- [x] 00 Prasyarat (Q1–Q6 memakai jawaban bawaan; belum dikonfirmasi pemilik project)
- [x] 02 Model dan migration
- [x] 03 Service
- [x] 04 Filament
- [x] 05 LKH mobile
- [x] 06 Laporan PDF
- [x] 07 Permission, notifikasi email, job (widget dashboard belum)
- [x] 08 E2E

## 6. Perbedaan implementasi dari rancangan

| Rancangan | Implementasi | Alasan |
| --- | --- | --- |
| Tanggal mulai dan akhir dipilih dengan DatePicker | **Mulai Pelaksanaan** dipilih dari daftar bulan (selalu tanggal 1) dan **Lama Kontrak (bulan)** diisi angka (minimal 12); akhir pelaksanaan dihitung otomatis | Mencegah tanggal yang salah; lebih mudah di layar kecil |
| Notifikasi database (panel) untuk LKH ditolak dan issue | Tidak dibuat; operator melihat status Ditolak dan alasannya di halaman Isi LKH. Pengingat perpanjangan lewat email | Panel belum punya tabel `notifications` dan lonceng notifikasi |
| Izin `ResolveIssue` untuk Finance dan Teknis | Tidak ditambahkan ke `RoleSeeder`. Untuk project Support Service, `ProjectIssueAccess` mengizinkan Finance/Teknis mencatat dan hanya role pembuat (atau Super Admin) menyelesaikan | Tidak mengubah aturan kendala Konsultan dan Konstruksi (Q6) |
| Widget dashboard (kepatuhan jadwal, LKH menunggu verifikasi, kontrak akan berakhir, tunggakan) | Belum dibuat | Di luar alur inti; dikerjakan setelah alur disetujui |
| Persentase termin bilangan bulat | `decimal(5,2)` di `trans_sales_term`, `trans_sales_invoice_dt`, `ms_term_dt`; model meng-cast ke float sehingga tampilan lama tetap "40%" | Q1: 11 × 8,33% + 8,37% = 100% |
