# Sequence Diagram Proses Penting

**Per:** 9 Desember 2026 (HEAD `0320f1e`).
**Sumber:** service di `app/Services` beserta pemanggilnya di halaman Filament. Semua service berjalan di dalam `DB::transaction` dengan `lockForUpdate()`; email dikirim setelah transaksi selesai (`DB::afterCommit`).

## 1. Tagih termin (Konsultan, dari progres sampai Lunas)

```mermaid
sequenceDiagram
    autonumber
    actor TK as Teknis/PPIC
    actor FI as Finance
    participant UI as Halaman Filament
    participant ST as UpdateProjectStageStatusService
    participant RP as RecalculateProjectProgressService
    participant CT as CheckTermReadyToBillService
    participant NT as NotifyTermReadyToBillService
    participant INV as CreateInvoiceFromTermsService
    participant PAY as Record/ConfirmPaymentService
    participant CP as CompleteProjectService
    participant DB as Database

    TK->>UI: Ubah Status tahap jadi Selesai
    UI->>ST: execute(tahap, Selesai, catatan)
    ST->>DB: kunci SO dan project
    alt project bukan Berjalan / tahap terkunci / status sama
        ST-->>UI: DomainException (pesan ditampilkan)
    end
    ST->>DB: simpan status tahap, isi tanggal kosong
    ST->>RP: execute(project)
    RP->>DB: progres = jumlah bobot tahap Selesai
    RP-->>ST: progres sebelum/sesudah
    alt progres turun di bawah threshold termin Lunas
        ST-->>UI: DomainException, seluruh perubahan dibatalkan
    end
    ST->>DB: catat trans_project_monitoring
    ST->>CT: execute(SO, progres)
    CT->>DB: termin Menunggu dengan threshold <= progres<br/>dan tanpa invoice aktif → Siap Ditagih
    CT-->>NT: setelah commit
    NT-->>FI: email "termin siap ditagih"
    ST->>CP: execute(project)
    CP->>DB: progres 100% → project Selesai<br/>(SO Selesai bila semua termin Lunas)

    FI->>UI: Buat Invoice di halaman SO, pilih termin
    UI->>INV: execute(SO, termin, tanggal, jatuh tempo, rekening)
    INV->>DB: cek SO Berjalan, termin Siap Ditagih, rekening aktif
    INV->>DB: simpan invoice Belum Dibayar + detail<br/>(PPN proporsional, invoice terakhir ambil sisa)
    INV->>DB: termin → Sudah Ditagih, tahap Selesai dikunci

    FI->>UI: Catat Pembayaran di halaman invoice
    UI->>PAY: RecordPaymentService.execute(invoice, data)
    PAY->>DB: nominal = total invoice, belum ada pembayaran aktif<br/>→ pembayaran Menunggu Verifikasi
    FI->>UI: Konfirmasi
    UI->>PAY: ConfirmPaymentService.execute(pembayaran)
    PAY->>DB: pembayaran Terkonfirmasi, invoice Lunas, termin Lunas
    PAY->>CP: execute(project)
    CP->>DB: bila project Selesai dan semua termin Lunas → SO Selesai (completed)
    UI-->>FI: notifikasi sukses, kwitansi bisa diunduh
```

Untuk Konstruksi, langkah 1–2 diganti **Centang** (`CheckConstructionStageService`) dan progres memakai bobot efektif tahap bertingkat; urutan selebihnya sama.

## 2. Aktivasi periode dan tutup periode Support Service

```mermaid
sequenceDiagram
    autonumber
    participant JOB as Penjadwal (service:activate-periods 00:10)
    actor TK as Teknis
    actor OP as Operator
    actor SV as Supervisor
    actor KL as Klien
    participant UI as Halaman Filament
    participant ACT as ActivateServicePeriodsService
    participant LKH as Start/Save/Submit/ReviewDailyReport
    participant RPT as BuildMaintenanceReportService
    participant CLS as CloseServicePeriodService
    participant RP as RecalculateProjectProgressService
    participant CP as CompleteProjectService
    participant DB as Database

    JOB->>ACT: execute(hari ini)
    ACT->>DB: periode Terjadwal, tanggal mulai <= hari ini,<br/>kontrak Aktif → Berjalan
    ACT->>DB: termin periode Menunggu → Siap Ditagih
    Note over ACT: setelah commit: email Siap Ditagih ke Finance

    loop setiap hari layanan
        OP->>UI: Isi LKH (HP)
        UI->>LKH: Start → Save → Submit
        LKH->>DB: LKH Draft → Dikirim
        SV->>UI: Verifikasi / Tolak
        UI->>LKH: ReviewDailyReportService.verify/reject
        LKH->>DB: LKH Diverifikasi / Ditolak
    end

    TK->>UI: Cetak Laporan Pemeliharaan periode
    UI->>RPT: susun dari LKH terverifikasi
    RPT-->>TK: PDF laporan
    TK->>KL: serahkan laporan
    KL-->>TK: laporan bertanda tangan
    TK->>UI: Tutup Periode (unggah berkas, penanda tangan klien)
    UI->>CLS: execute(periode, path berkas, data)
    CLS->>DB: kunci periode
    alt periode bukan Berjalan / bulan belum berakhir / periode sebelumnya belum Ditutup / berkas tidak ada
        CLS-->>UI: DomainException atau ValidationException
    end
    CLS->>DB: periode Ditutup (closed_by, closed_at)
    opt semua periode kontrak sudah Ditutup
        CLS->>DB: kontrak → Berakhir
    end
    CLS->>RP: execute(project)
    RP->>DB: progres = periode Ditutup × 100 / jumlah periode
    CLS->>CP: execute(project)
    CP->>DB: progres 100% → project Selesai,<br/>SO Selesai bila semua termin Lunas
    UI-->>TK: notifikasi sukses
```

Penagihan periode mengikuti diagram §1 mulai dari langkah Buat Invoice. Penutupan periode tidak menunggu pembayaran (tagih di awal).
