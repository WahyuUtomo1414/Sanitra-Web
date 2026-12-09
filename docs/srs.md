# SRS — Cara Memakainya di Project Ini

**Tanggal:** 15 November 2026

Dokumen ini menjelaskan kedudukan SRS terhadap kode, supaya siapa pun yang mengerjakan project (termasuk agent) tahu bagian mana yang mengikat dan bagian mana yang boleh berbeda.

## 1. Dokumen acuan

Semua file berada di luar repository, di folder `Sanitra/Berkas/Dokumen Utama/` (sejajar dengan folder `sanitra web`).

| Dokumen | Nomor | Isi |
| --- | --- | --- |
| SRS Aplikasi Web Internal Sanitra v2.0 | 10 November 2026 | Kebutuhan sistem, alur per tipe project, status, hak akses, ERD |
| Penawaran awal | SQ/2026/09/0001 | Master data, quotation, sales order, project Konsultan, alur dasar Konstruksi, invoice, pembayaran, dashboard, notifikasi |
| Penawaran Tambahan | SQ/2026/11/0001 | Planning dan Kurva S Konstruksi, Support Service, BAST. **Ditandatangani dan DP sudah dibayar** (dikonfirmasi pemilik project 21 November 2026): semua isinya termasuk ruang lingkup |
| MoU | MoU/2026/11/0001 | Kerahasiaan, akses server, hak source code, UAT, garansi |

Catatan nama file: PDF SRS bernama `..._v2.1_...` tetapi isinya versi 2.0. PDF di `Berkas/UML/` adalah draft sebelum SRS v2.0 dan sebagian isinya sudah usang (misalnya alur "Menunggu DP").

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
| 4 | `trans_sales_term.percentage` desimal dan kolom `trigger_type` | Ditunda sampai Support Service dikerjakan | Belum diperlukan Konsultan |
| 5 | Tipe project (Konsultan, Konstruksi, Support Service, atau tipe lain) menentukan alur | Kolom `ms_project_type.category` (enum `ProjectCategory`, label **Alur Kerja**) memilih mesin alur. Tipe tetap menyimpan nama, perusahaan, dan master workflow; beberapa tipe boleh berbagi satu alur. Alur dikunci setelah tipe dipakai quotation atau project. Full/Half Service tetap `service_type` di kontrak, bukan tipe | Tipe bisa bertambah (perusahaan lain, varian pekerjaan) tanpa mengubah kode; logika tidak bergantung pada nama tipe |
| BAST | Master butir, template, dan jawaban per butir (lima tabel) | Satu tabel `trans_bast` berisi nama, periode, dan laporan pekerjaan, mengikuti contoh dokumen dari Sanitra | Sanitra memilih format dokumennya sendiri yang lebih sederhana |
| 6 | Support Service: periode 30 hari sejak tanggal mulai kontrak | Periode per bulan kalender; pelaksanaan wajib mulai tanggal 1, masa kontrak minimal 12 bulan | Keputusan pemilik project 24 November 2026; rancangan di [task/support-service/](task/support-service/README.md) |
| 7 | Support Service: Laporan Pemeliharaan bertanda tangan menjadi dasar penagihan periode | Termin periode Siap Ditagih di tanggal 1 (tagih di awal); laporan bertanda tangan hanya syarat menutup periode. Layanan tetap berjalan walau belum dibayar; tunggakan ditangani Finance lewat project issue yang menangguhkan layanan | Keputusan pemilik project 24 November 2026 |
| 8 | Support Service: Laporan Pemeliharaan dikelompokkan per frekuensi (harian, mingguan, bulanan) | Laporan mengikuti daftar pekerjaan Lembar Kerja Harian; tanpa kolom frekuensi | Arahan pelanggan Sanitra (24 November 2026) |

Tambahkan baris baru di tabel ini setiap kali ada keputusan teknis yang berbeda dari SRS.

## 4. Dokumen turunan di repository

| Dokumen | Isi |
| --- | --- |
| [bisnis-type/](riwayat/bisnis-type/) | Alur per tipe project menurut SRS v2.0 dan mapping terhadap kode |
| [task/](task/README.md) | Daftar pekerjaan per tipe project dan per modul |
| [bisnis-flow/](riwayat/bisnis-flow/) | Alur modul sales. Acuan alur sales mengikuti SRS v2.0 |
| [agent-briefing.md](riwayat/agent-briefing.md) | Briefing siap tempel untuk agent apa pun yang membantu di project ini |
| [prd.md](riwayat/prd.md) | Ringkasan produk berdasarkan SRS v1.0. Sudah usang, hanya untuk riwayat |

Bila dokumen di repository bertentangan dengan SRS v2.0 dalam hal alur makro, SRS v2.0 yang dipakai. Bila bertentangan dalam hal teknis, dokumen di `bisnis-type/` dan `task/` yang dipakai.
