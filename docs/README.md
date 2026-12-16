# Dokumentasi Sanitra

Aplikasi web internal Sanitra untuk penjualan jasa, project, invoice, dan pembayaran. Dokumen di sini ditulis untuk developer, agent, dan pemilik project.

**Baru pertama kali?** Baca [alur umum](modul/00-alur-umum.md), lalu [mulai kerja](panduan/mulai-kerja.md).

## Mau mengerjakan apa?

| Keperluan | Baca |
| --- | --- |
| Tahu apa yang belum selesai | [status.md](status.md) |
| Quotation | [quotation.md](modul/quotation.md) |
| Sales Order dan termin | [sales-order-termin.md](modul/sales-order-termin.md) |
| Invoice, pembayaran, kwitansi | [invoice-pembayaran.md](modul/invoice-pembayaran.md) |
| Project, tahap, dan kendala | [project.md](modul/project.md) |
| Project Konsultan | [konsultan.md](modul/konsultan.md) |
| Planning, Gantt, Kurva S | [konstruksi.md](modul/konstruksi.md) |
| Kontrak layanan dan LKH | [support-service.md](modul/support-service.md) |
| Berita acara serah terima | [bast.md](modul/bast.md) |
| Portal klien (`/portal`) | [portal-client.md](modul/portal-client.md) |
| Master data dan import Excel | [master-data.md](modul/master-data.md) |
| Pola kode, service, status, nomor dokumen | [arsitektur.md](teknis/arsitektur.md) |
| Migration dan aturan tabel | [database.md](teknis/database.md), [erd.md](diagram/erd.md), [migration-squash.md](teknis/migration-squash.md) |
| Role, izin, widget dashboard | [hak-akses.md](teknis/hak-akses.md) |
| Form, tabel, tema, upload | [filament.md](teknis/filament.md) |
| PDF, email, Excel | [pdf-email-excel.md](teknis/pdf-email-excel.md) |
| Menelusuri error dan jadwal otomatis | [log-dan-jadwal.md](teknis/log-dan-jadwal.md) |
| Menjalankan atau menulis test | [testing-safety.md](testing-safety.md), lalu [testing-e2e.md](panduan/testing-e2e.md) |
| Mengisi data awal | [seeding.md](panduan/seeding.md) |
| Memasang di server | [deployment.md](panduan/deployment.md) untuk hosting biasa, [docker.md](docker.md) untuk Proxmox |
| Membandingkan aplikasi dengan kontrak | [srs.md](srs.md), [selisih.md](diagram/selisih.md) |

## Isi folder

| Folder | Isi | Acuan? |
| --- | --- | --- |
| `modul/` | Cara kerja tiap fitur | Ya |
| `teknis/` | Pola yang dipakai semua fitur | Ya |
| `panduan/` | Langkah kerja | Ya |
| `diagram/` | ERD, use case, activity, state, sequence | Ya |
| `task/` | Rancangan sebelum fitur dibuat | Tidak, hanya latar belakang |
| `riwayat/` | Catatan harian dan dokumen lama | Tidak |

## Bila isinya bertentangan

1. Kode menunjukkan perilaku yang berlaku sekarang.
2. Dokumen modul menunjukkan perilaku yang dimaksud, beserta alasannya bila tercatat.
3. SRS mengikat untuk alur besar, kecuali keputusan yang dicatat di [srs.md](srs.md) §3.

Bila kode dan dokumen berbeda, laporkan. Jangan langsung menganggap salah satunya benar.

Setiap dokumen di `modul/`, `teknis/`, dan `panduan/` mencantumkan tanggal dan commit terakhir kali dicek ke kode.
