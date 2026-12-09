# Alur Umum

> **Dicek ke kode:** 9 Desember 2026, commit `e3822b7`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

Baca dokumen ini lebih dulu. Isinya alur dari penawaran sampai lunas, siapa mengerjakan apa, dan arti istilah yang dipakai di dokumen lain.

## 1. Aplikasi ini untuk apa

Sanitra memakai aplikasi ini untuk mengelola penjualan jasa dan pelaksanaannya: quotation, sales order, project, invoice, dan pembayaran. Penggunanya hanya karyawan; klien tidak punya akun.

Ada tiga jenis pekerjaan dengan cara kerja berbeda: **Konsultan**, **Konstruksi**, dan **Support Service**.

## 2. Alur dari penawaran sampai lunas

```mermaid
flowchart TD
    Q[Quotation disetujui] --> SO[Sales Order Berjalan]
    SO --> P[PPIC membuat project]
    P --> K[Konsultan: ubah status tahap]
    P --> S[Konstruksi: planning lalu centang tahap]
    P --> L[Support Service: kontrak, periode, LKH]
    K --> T[Termin Siap Ditagih]
    S --> T
    L --> T
    T --> I[Finance membuat invoice]
    I --> B[Pembayaran dikonfirmasi]
    B --> D{Project Selesai dan semua termin Lunas?}
    D -->|Ya| E[Sales Order Selesai]
    D -->|Belum| P2[Pekerjaan dan penagihan berlanjut]
```

| Langkah | Pelaku | Dokumen |
| --- | --- | --- |
| Menyusun dan mengirim quotation, mencatat jawaban klien | Marketing | [quotation.md](quotation.md) |
| Sales Order dan termin dibuat otomatis | Sistem | [sales-order-termin.md](sales-order-termin.md) |
| Membuat project | PPIC | [project.md](project.md) |
| Menjalankan pekerjaan | Teknis, PPIC, Operator, Supervisor | [konsultan.md](konsultan.md), [konstruksi.md](konstruksi.md), [support-service.md](support-service.md) |
| Serah terima pekerjaan | Teknis | [bast.md](bast.md) |
| Menagih dan mengonfirmasi pembayaran | Finance | [invoice-pembayaran.md](invoice-pembayaran.md) |

Yang sering disalahpahami:

- **Tidak ada DP wajib.** Uang muka hanyalah termin berambang 0%, dan project bisa berjalan sebelum dibayar.
- **Satu quotation, satu Sales Order, satu project.**
- **Project Selesai tidak sama dengan lunas.** Project Selesai pada progres 100%; Sales Order menunggu semua termin Lunas.
- **BAST tidak memengaruhi tagihan atau progres.**

## 3. Perbedaan tiga alur kerja

| | Konsultan | Konstruksi | Support Service |
| --- | --- | --- | --- |
| Satuan pekerjaan | Tahap | Tahap dan sub-pekerjaan | Periode bulanan dan LKH harian |
| Asal | Master tahap | Planning final | Kontrak layanan |
| Cara mencatat selesai | Ubah status | Centang dengan tanggal | Tutup periode |
| Progres | Jumlah bobot tahap Selesai | Jumlah bobot pekerjaan tercentang | Periode ditutup ÷ jumlah periode |
| Termin Siap Ditagih | Progres ≥ ambang | Progres ≥ ambang | Saat periode mulai |
| Bukti pekerjaan | BAST | BAST I dan II | Laporan Pemeliharaan |
| Kurva S | Tidak | Ya | Tidak |

## 4. Role

| Role | Pekerjaan utama |
| --- | --- |
| Super Admin (`super_admin`) | Semua akses. Satu-satunya yang bisa menutup Sales Order manual dan melakukan override. Dokumen lama menyebutnya Owner |
| Admin | Master data dan import |
| Marketing | Quotation dan klien |
| PPIC | Membuat project, menyusun tahap dan planning, menyelesaikan kendala |
| Teknis | Melaporkan progres, mencatat kendala, BAST, kontrak layanan. Hanya project perusahaannya |
| Finance | Invoice, pembayaran, dan kendala tunggakan Support Service |
| Supervisor | Memeriksa LKH |
| Operator | Mengisi LKH |

Izin rinci ada di [hak-akses.md](../teknis/hak-akses.md).

## 5. Istilah

| Istilah | Arti |
| --- | --- |
| Alur kerja | Cara kerja project: Konsultan, Konstruksi, atau Support Service. Kolom `category` di tipe project |
| Tipe project | Jenis pekerjaan yang dijual. Punya perusahaan, alur kerja, dan daftar tahap |
| Termin | Bagian tagihan dari satu Sales Order |
| Ambang (threshold) | Progres minimal supaya termin bisa ditagih |
| Retensi | Termin yang ditahan sampai progres 100% |
| Invoice aktif | Invoice yang tidak dibatalkan |
| Tahap terkunci | Tahap Selesai yang sudah masuk dasar tagihan |
| Override | Mengubah tahap terkunci, hanya Super Admin, wajib beralasan |
| Kendala | Catatan hambatan yang membuat project Terkendala |
| Planning | Rencana tahap, bobot, dan jadwal project Konstruksi |
| Baseline | Planning final versi 1, pembanding setelah ada revisi |
| Kurva S | Grafik rencana dan realisasi per minggu |
| LKH | Lembar Kerja Harian operator Support Service |
| IPAL | Instalasi Pengolahan Air Limbah, objek layanan Support Service |
| BAST | Berita Acara Serah Terima |

## 6. Kode aturan

Kode aturan dipakai di dokumen dan komentar kode. Cari kodenya dengan `grep -rn "KS-03" docs/modul app`.

| Awalan | Bidang | Dokumen |
| --- | --- | --- |
| `BR-` | Penjualan dan penagihan | Quotation, Sales Order, invoice |
| `K-` | Project umum dan Konsultan | [project.md](project.md), [konsultan.md](konsultan.md) |
| `KS-` | Konstruksi | [konstruksi.md](konstruksi.md) |
| `K1`–`K11` | Keputusan tahap dua level | [konstruksi.md](konstruksi.md) |
| `SS-` | Support Service | [support-service.md](support-service.md) |
| `B-` | BAST | [bast.md](bast.md) |
| `E-`, `A-`, `T-` | Selisih diagram lama dan kode | [selisih.md](../diagram/selisih.md) |
