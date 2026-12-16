# State Diagram Status

**Per:** 9 Desember 2026 (HEAD `0320f1e`).
**Sumber:** enum `app/Enums/Status/*` (kode dan label) dan setiap `update(['status_id' => …])` di `app/Services`. Label di diagram memakai label tampilan aplikasi; kode database ditulis di tabel bawah tiap diagram.

Yang memicu transisi ditulis di panah: aksi pengguna (dengan role) atau **otomatis** (dijalankan sistem saat aksi lain disimpan) atau **penjadwal** (cron harian).

## 1. Quotation

```mermaid
stateDiagram-v2
    [*] --> Draft : Marketing buat
    Draft --> Dikirim : Kirim (item ada, termin 100%)
    Dikirim --> Draft : Revisi
    Dikirim --> Ditolak : Tolak
    Dikirim --> Disetujui : Setujui, SO dibuat otomatis
    Ditolak --> [*]
    Disetujui --> [*]
```

| Kode | Label | Catatan |
| --- | --- | --- |
| `draft` | Draft | Satu-satunya status yang boleh diubah item, termin, dan templatenya |
| `sent` | Dikirim | |
| `approved` | Disetujui | Read-only |
| `rejected` | Ditolak | Read-only |

## 2. Sales Order

```mermaid
stateDiagram-v2
    [*] --> Berjalan : otomatis saat quotation disetujui
    Berjalan --> Selesai : otomatis, project Selesai dan semua termin Lunas<br/>(close_reason = completed)
    Berjalan --> Selesai : Super Admin Tutup SO<br/>(close_reason = completed / manual)
    Selesai --> [*]
```

| Kode | Label | Catatan |
| --- | --- | --- |
| `open` | Berjalan | Project dan invoice hanya bisa dibuat saat Berjalan |
| `closed` | Selesai | Alasan disimpan di `close_reason`: `completed` (Selesai) atau `manual` (Dibatalkan). Tutup manual ditolak bila masih ada invoice Belum Dibayar |

Status `draft` SO lama sudah dipindah ke `open` (migration 15 November) dan dinonaktifkan.

## 3. Termin

```mermaid
stateDiagram-v2
    [*] --> Draft : dibuat di quotation
    Draft --> Menunggu : otomatis saat SO dibuat
    Menunggu --> SiapDitagih : otomatis, progres >= threshold<br/>(Support Service: periode mulai Berjalan)
    SiapDitagih --> SudahDitagih : Finance buat invoice
    SudahDitagih --> SiapDitagih : Finance batalkan invoice
    SudahDitagih --> Lunas : Finance konfirmasi pembayaran
    Lunas --> [*]

    SiapDitagih : Siap Ditagih
    SudahDitagih : Sudah Ditagih
```

| Kode | Label | Catatan |
| --- | --- | --- |
| `draft` | Draft | Tetap Draft bila quotation ditolak |
| `pending` | Menunggu | |
| `ready_to_bill` | Siap Ditagih | Email ke Finance. Tidak mundur walau progres turun |
| `invoiced` | Sudah Ditagih | |
| `paid` | Lunas | |

## 4. Project

```mermaid
stateDiagram-v2
    [*] --> Berjalan : PPIC buat dari SO
    Berjalan --> Terkendala : kendala dicatat
    Terkendala --> Berjalan : kendala terbuka terakhir diselesaikan
    Terkendala --> Selesai : kendala terakhir diselesaikan<br/>dan progres sudah 100%
    Berjalan --> Selesai : otomatis, progres 100%
    Berjalan --> Dibatalkan : Super Admin Tutup SO
    Terkendala --> Dibatalkan : Super Admin Tutup SO
    Selesai --> [*]
    Dibatalkan --> [*]
```

| Kode | Label | Catatan |
| --- | --- | --- |
| `on_progress` | Berjalan | Satu-satunya status yang boleh mengubah tahap, planning, atau mengisi LKH |
| `blocked` | Terkendala | Berlaku semua tipe. Support Service: layanan ditangguhkan |
| `completed` | Selesai | Progres: Konsultan = bobot tahap Selesai; Konstruksi = bobot efektif tahap Selesai; Support Service = periode Ditutup / jumlah periode |
| `cancelled` | Dibatalkan | |

Progres 100% yang tercapai saat Terkendala (mis. periode terakhir Support Service ditutup) diselesaikan saat kendala terakhir ditutup (perbaikan T-05). Progres disimpan bulat (`progress_percentage`, untuk termin) dan desimal (`progress_exact`, untuk tampilan).

## 5. Tahap project

```mermaid
stateDiagram-v2
    state "Konsultan: Ubah Status (Teknis/PPIC)" as K {
        [*] --> BelumDimulai
        BelumDimulai --> SedangDikerjakan
        BelumDimulai --> Terkendala
        BelumDimulai --> Selesai
        SedangDikerjakan --> Selesai
        SedangDikerjakan --> Terkendala
        Terkendala --> SedangDikerjakan
        Terkendala --> Selesai
        Selesai --> SedangDikerjakan : mundur, catatan wajib
        SedangDikerjakan --> BelumDimulai : mundur, catatan wajib
        Selesai --> Terkunci : invoice dibuat
        Terkunci --> Selesai : semua invoice dibatalkan
        BelumDimulai : Belum Dimulai
        SedangDikerjakan : Sedang Dikerjakan
        Terkunci : Selesai (terkunci)
    }
    state "Konstruksi: Centang (Teknis/PPIC)" as C {
        [*] --> Belum
        Belum --> Dicentang : Centang, tanggal selesai
        Dicentang --> Belum : Batal centang, alasan wajib
        Dicentang --> TerkunciC : invoice dibuat
        Belum : Belum Dimulai
        Dicentang : Selesai
        TerkunciC : Selesai (terkunci)
    }
```

| Kode | Label | Catatan |
| --- | --- | --- |
| `draft` | Belum Dimulai | |
| `on_progress` | Sedang Dikerjakan | Konsultan saja |
| `blocked` | Terkendala | Konsultan saja; catatan wajib |
| `completed` | Selesai | "Terkunci" bukan status, melainkan `editable = false` |

- Konsultan boleh pindah ke status apa pun yang berbeda; catatan wajib bila Terkendala atau mundur.
- Tahap terkunci hanya berubah lewat **Override Super Admin** (alasan wajib; Konstruksi hanya antara Belum Dimulai dan Selesai).
- Konstruksi: tahap induk mengikuti subtahapnya dan tidak bisa dicentang langsung.
- Mundur status, batal centang, override, atau finalisasi revisi planning ditolak bila progres project jadi di bawah threshold termin yang sudah Lunas.

## 6. Kendala project

```mermaid
stateDiagram-v2
    [*] --> Terbuka : dicatat (project Berjalan/Terkendala)
    Terbuka --> Terselesaikan : diselesaikan, catatan wajib
    Terselesaikan --> [*]
```

Pencatat dan penyelesai: Konsultan/Konstruksi lewat izin `CreateIssue` (Teknis, PPIC) dan `ResolveIssue` (PPIC); Support Service hanya Finance atau Teknis, diselesaikan oleh role yang sama.

## 7. Planning Konstruksi

```mermaid
stateDiagram-v2
    [*] --> Draft : versi 1 dibuat saat project dibuat
    Draft --> Final : PPIC finalisasi (bobot 100%, tanggal lengkap)
    Final --> [*]
    Final --> DraftRevisi : PPIC buat revisi (alasan wajib)
    DraftRevisi --> FinalRevisi : PPIC finalisasi revisi
    FinalRevisi --> DraftRevisi : revisi berikutnya
    DraftRevisi : Draft (versi n+1)
    FinalRevisi : Final (versi n+1)
```

Setiap revisi adalah baris `trans_project_planning_hd` baru; versi lama tetap Final. Revisi hanya dari versi terbaru yang sudah Final.

## 8. Invoice

```mermaid
stateDiagram-v2
    [*] --> BelumDibayar : Finance buat dari termin Siap Ditagih
    BelumDibayar --> Lunas : Finance konfirmasi pembayaran
    BelumDibayar --> Dibatalkan : Finance batalkan (alasan wajib,<br/>tidak ada pembayaran Menunggu/Terkonfirmasi)
    Lunas --> [*]
    Dibatalkan --> [*]
    BelumDibayar : Belum Dibayar
```

Kode: `unpaid` (Belum Dibayar), `paid` (Lunas), `void` (Dibatalkan).

## 9. Pembayaran

```mermaid
stateDiagram-v2
    [*] --> Menunggu : Finance catat (nominal = total invoice)
    Menunggu --> Terkonfirmasi : Finance konfirmasi
    Menunggu --> Ditolak : Finance tolak (alasan wajib)
    Terkonfirmasi --> [*]
    Ditolak --> [*]
    Menunggu : Menunggu Verifikasi
```

Kode: `pending`, `confirmed`, `rejected`. Satu invoice hanya boleh punya satu pembayaran Menunggu atau Terkonfirmasi; setelah Ditolak, pembayaran baru boleh dicatat. Kwitansi hanya untuk pembayaran Terkonfirmasi.

## 10. Kontrak Layanan

```mermaid
stateDiagram-v2
    [*] --> Aktif : Teknis buat kontrak
    Aktif --> Berakhir : otomatis, periode terakhir Ditutup
    Aktif --> Berakhir : Super Admin Tutup SO
    Berakhir --> [*]
```

Kode: `active`, `ended`. Tidak ada status Diperpanjang: perpanjangan memakai quotation, Sales Order, project, dan kontrak baru. Status `extended` dihapus dari enum 16 Desember 2026; baris lamanya di `ms_status` dinonaktifkan `StatusSeeder`.

## 11. Periode Layanan

```mermaid
stateDiagram-v2
    [*] --> Terjadwal : dibuat bersama kontrak
    Terjadwal --> Berjalan : tanggal mulai tiba<br/>(saat kontrak dibuat, atau penjadwal 00:10)
    Berjalan --> Ditutup : Teknis Tutup Periode<br/>(bulan berakhir, laporan bertanda tangan,<br/>periode sebelumnya sudah Ditutup)
    Ditutup --> [*]
```

Kode: `scheduled`, `running`, `closed`. Saat periode menjadi Berjalan, termin periode itu menjadi Siap Ditagih. Status tagih periode dibaca dari termin, bukan dari periode.

## 12. Lembar Kerja Harian (LKH)

```mermaid
stateDiagram-v2
    [*] --> Draft : Operator mulai LKH (hari ini)
    Draft --> Dikirim : Operator kirim (semua baris terisi,<br/>keterangan K/R lengkap)
    Dikirim --> Diverifikasi : Supervisor verifikasi
    Dikirim --> Ditolak : Supervisor tolak (alasan wajib)
    Ditolak --> Dikirim : Operator perbaiki dan kirim ulang
    Diverifikasi --> [*]
```

Kode: `draft`, `submitted`, `verified`, `rejected`. LKH hanya dibuat untuk tanggal hari ini; Draft yang tanggalnya sudah lewat tetap Draft tetapi terkunci (tidak bisa diisi atau dikirim). LKH Ditolak tetap bisa diperbaiki. LKH hanya bisa diubah operator pengisinya, saat Draft/Ditolak, selama kontrak Aktif, project Berjalan, dan periode Berjalan.

## 13. BAST

```mermaid
stateDiagram-v2
    [*] --> Draft : Teknis buat BAST Dengan Pemeriksaan
    [*] --> Lengkap : Teknis buat BAST Langsung
    Draft --> Lengkap : semua butir wajib terjawab
    Lengkap --> Draft : jawaban wajib dikosongkan
    Lengkap --> Ditandatangani : Teknis unggah dokumen bertanda tangan
    Draft --> [*] : Teknis hapus
    Lengkap --> [*] : Teknis hapus
    Ditandatangani --> [*]
```

Kode: `draft`, `complete`, `signed`. Status dihitung ulang setiap BAST disimpan. PDF dan unggah hanya saat Lengkap; BAST Ditandatangani tidak bisa diubah.
