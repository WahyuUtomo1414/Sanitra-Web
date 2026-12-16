# SRS — Cara Memakainya di Project Ini

**Diperbarui:** 9 Desember 2026

Dokumen ini menjelaskan kedudukan SRS terhadap kode, supaya siapa pun yang mengerjakan project (termasuk agent) tahu bagian mana yang mengikat dan bagian mana yang boleh berbeda.

## 1. Dokumen acuan

Semua file berada di luar repository, di folder `Sanitra/Berkas/Dokumen Utama/` (sejajar dengan folder `sanitra web`).

| Dokumen | Nomor | Isi |
| --- | --- | --- |
| SRS Aplikasi Web Internal Sanitra v2.0 | 10 November 2026 | Kebutuhan sistem, alur per tipe project, status, hak akses, ERD |
| Penawaran awal | SQ/2026/09/0001 | Master data, quotation, sales order, project Konsultan, alur dasar Konstruksi, invoice, pembayaran, dashboard, notifikasi |
| Penawaran Tambahan | SQ/2026/11/0001 | Planning dan Kurva S Konstruksi, Support Service, BAST. **Ditandatangani dan DP sudah dibayar** (dikonfirmasi pemilik project 21 November 2026): semua isinya termasuk ruang lingkup |
| MoU | MoU/2026/11/0001 | Kerahasiaan, akses server, hak source code, UAT, garansi |

Catatan nama file: PDF SRS bernama `..._v2.1_...` tetapi isinya versi 2.0. PDF di `Berkas/UML/Arsip/` adalah draft sebelum SRS v2.0 dan sebagian isinya sudah usang (misalnya alur "Menunggu DP").

## 2. Aturan pakai

**SRS mengikat pada alur bisnis makro. Detail teknis boleh berbeda.**

SRS disusun cepat untuk kebutuhan kontrak, sehingga sisi teknisnya tidak dibahas rinci. Pembagiannya:

| Mengikuti SRS | Boleh berbeda dari SRS |
| --- | --- |
| Urutan alur: quotation → sales order → project → termin → invoice → pembayaran | Nama dan struktur tabel serta kolom |
| Alur per tipe project (Konsultan, Konstruksi, Support Service) | Jumlah tabel dan cara menyimpan data |
| Daftar status dan maknanya | Cara lampiran disimpan |
| Siapa boleh melakukan apa (matriks hak akses) | Bentuk form dan tata letak halaman |
| Aturan bisnis: bobot 100, termin dikunci, tahap terkunci setelah ditagih | Nama service, enum, dan permission |
| Ruang lingkup: fitur apa yang termasuk | Mekanisme teknis di balik sebuah aturan |

Penyimpangan teknis **bukan** Change Request dan tidak perlu ditandai sebagai masalah. Cukup dicatat di bagian 3.

Perubahan mikro diperkirakan sedikit dan terutama ada di Konstruksi dan Support Service.

## 3. Penyimpangan teknis yang sudah diputuskan

| No | Di SRS | Di aplikasi | Alasan |
| --- | --- | --- | --- |
| 1 | Status Terkendala project disimpan sebagai kolom `status_notes` di `trans_project_hd`, khusus Konstruksi | Tabel `trans_project_issue`: satu baris per kejadian kendala, berlaku untuk semua tipe project termasuk Konsultan | Kendala bisa terjadi berkali-kali, punya lampiran, dan punya status penyelesaian |
| 2 | Tidak menyebut lampiran kendala | Lampiran kendala memakai tabel `ms_document` (banyak file per kendala) | Memakai mekanisme dokumen yang sudah ada |
| 3 | Log monitoring selalu merujuk satu tahap | `trans_project_monitoring.project_dt_id` nullable, agar perubahan status di level project ikut tercatat | Status project sekarang berubah karena kendala |
| 4 | `trans_sales_term.percentage` desimal dan kolom `trigger_type` | `percentage` sudah desimal (24 November 2026). `trigger_type` tidak dibuat: termin Support Service memakai ambang 0 dan ditunjuk oleh periodenya | Alasan tidak membuat `trigger_type` tidak tercatat |
| 5 | Tipe project (Konsultan, Konstruksi, Support Service, atau tipe lain) menentukan alur | Kolom `ms_project_type.category` (enum `ProjectCategory`, label **Alur Kerja**) memilih mesin alur. Tipe tetap menyimpan nama, perusahaan, dan master workflow; beberapa tipe boleh berbagi satu alur. Alur dikunci setelah tipe dipakai quotation atau project. Full/Half Service tetap `service_type` di kontrak, bukan tipe | Tipe bisa bertambah (perusahaan lain, varian pekerjaan) tanpa mengubah kode; logika tidak bergantung pada nama tipe |
| BAST | Master butir, template, dan jawaban per butir (lima tabel) | Sudah mengikuti SRS sejak 13 Desember 2026 (`trans_bast` sebagai header). Ditambah jenis **Langsung** tanpa butir, format contoh Sanitra | BAST Langsung diminta Sanitra untuk serah terima sederhana; dicatat di Lampiran Penyesuaian UAT ([bast.md](modul/bast.md)) |
| 6 | Support Service: periode 30 hari sejak tanggal mulai kontrak | Periode per bulan kalender; pelaksanaan wajib mulai tanggal 1, masa kontrak minimal 12 bulan | Keputusan pemilik project 24 November 2026; rancangan di [task/support-service/](task/support-service/README.md) |
| 7 | Support Service: Laporan Pemeliharaan bertanda tangan menjadi dasar penagihan periode | Termin periode Siap Ditagih di tanggal 1 (tagih di awal); laporan bertanda tangan hanya syarat menutup periode. Layanan tetap berjalan walau belum dibayar; tunggakan ditangani Finance lewat project issue yang menangguhkan layanan | Keputusan pemilik project 24 November 2026 |
| 8 | Support Service: Laporan Pemeliharaan dikelompokkan per frekuensi (harian, mingguan, bulanan) | Laporan mengikuti daftar pekerjaan Lembar Kerja Harian; tanpa kolom frekuensi | Arahan pelanggan Sanitra (24 November 2026) |
| 9 | Tahap Konstruksi satu tingkat | Tahap dan sub-pekerjaan (`parent_id`); pekerjaan dicentang selesai | Rancangan 29 November 2026 di [task/konstruksi-bertingkat/](task/konstruksi-bertingkat/README.md) |
| 10 | Satu planning per project | Planning punya versi dan bisa direvisi dengan alasan; versi 1 menjadi pembanding | Rancangan yang sama |
| 11 | Tidak ada template termin dan retensi | Master Template Termin dan penanda `is_retention` | Rancangan 24 November 2026 di [task/termin/](task/termin/README.md) |
| 12 | Item tidak dibatasi alur kerja | `ms_item.project_category`, boleh kosong | Alasan tidak tercatat |
| 13 | LKH boleh diisi mundur | Hanya pada hari yang sama | Keputusan 6 Desember 2026 |
| 14 | Teknis tidak dibedakan per perusahaan | Teknis hanya melihat data perusahaannya | Perubahan 6 Desember 2026 |
| 15 | Akun nonaktif ditolak masuk | Akun tanpa karyawan aktif juga ditolak, kecuali Super Admin | Rekomendasi analisa kode, dikerjakan 8 Desember 2026 |
| 16 | Progres satu kolom bilangan bulat | Ditambah `progress_exact` untuk tampilan; kolom bulat tetap dipakai ambang termin | Rekomendasi analisa kode, dikerjakan 8 Desember 2026 |
| 17 | Role Owner, Marketing, Teknis, Finance | Owner menjadi Super Admin; ditambah Admin, PPIC, Supervisor, Operator | Alasan tidak tercatat di sini; pembagian tugasnya di [00-alur-umum.md](modul/00-alur-umum.md) §4 |
| 18 | Kontrak Support Service bisa Diperpanjang (`renewed`) | Tidak ada perpanjangan di kontrak; perpanjangan = quotation, Sales Order, project, dan kontrak baru. Status `extended` dihapus | Keputusan pemilik project 10 dan 16 Desember 2026 |
| 19 | Tidak ada akses untuk klien | Panel Portal Client `/portal` hanya-baca untuk project Konsultan dan Konstruksi ([portal-client.md](modul/portal-client.md)) | Penawaran Tambahan 2, dirancang 12 Desember 2026 |

Perbandingan per tabel dan per alur, termasuk yang belum dikonfirmasi pemilik project, ada di [selisih.md](diagram/selisih.md).

Tambahkan baris baru di tabel ini setiap kali ada keputusan teknis yang berbeda dari SRS.

## 4. Dokumen turunan di repository

Daftar dokumen ada di [README.md](README.md). Bila alur besar di repository bertentangan dengan SRS v2.0 dan tidak tercatat di §3, SRS yang dipakai. Untuk hal teknis, dokumen di `modul/` dan `teknis/` yang dipakai.
