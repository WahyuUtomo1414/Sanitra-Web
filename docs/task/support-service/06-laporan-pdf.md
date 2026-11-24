# Task 06 — Laporan Pemeliharaan (PDF)

**Tujuan:** mencetak Laporan Pemeliharaan satu periode dari LKH terverifikasi, mengikuti daftar pekerjaan harian dan tata letak contoh Excel (judul, lokasi, kolom tanggal, tanda tangan).

**Pola:** `BastPdfDataService` / `ProjectSCurvePdfDataService` + view di `resources/views/pdf/`, logo dan kop dari `PdfDocumentDataService` (per perusahaan).

## 1. Data

### `BuildMaintenanceReportService::execute(TransServicePeriod $period): array`

- [ ] Kepala: judul "LAPORAN PEMELIHARAAN SISTEM INSTALASI PENGOLAHAN AIR LIMBAH (IPAL)", lokasi (kontrak), "Pelaksanaan (Bulan {Januari 2027})", client.
- [ ] Kolom tanggal: 1 sampai akhir bulan (28–31); tiap tanggal ditandai hari layanan atau bukan (Half Service).
- [ ] Baris: dari `trans_service_daily_dt` LKH berstatus `verified` di periode itu, dikelompokkan Bagian → Grup → Pekerjaan (kunci `checklist_dt_id`; Lain-lain per `task_name`), urut `section`, `group_sequence`, `sequence`. Grup `is_single_row` satu baris. Bila belum ada LKH terverifikasi, baris diambil dari master aktif (laporan kosong, keputusan no. 15).
- [ ] Sel: ✓ bila `work_status = S` pada tanggal itu; kosong bila B atau tidak ada LKH; arsir bila bukan hari layanan.
- [ ] Ringkasan opsional di bawah tabel: daftar kondisi K/R beserta tanggal dan keterangan.
- [ ] Tanda tangan: Disiapkan oleh — operator utama (Operator IPAL); Diperiksa oleh — supervisor kontrak (Q4); Mengetahui — `customer_signer_name` dan `customer_signer_position` bila diisi, selain itu baris kosong.

## 2. Tampilan PDF

- [ ] View `resources/views/pdf/maintenance-report.blade.php`, A4 **landscape** (31 kolom tanggal), font kecil untuk kolom tanggal, nomor dan nama pekerjaan seperti Excel harian (A, 1, a.).
- [ ] Aksi **Cetak Laporan** di relation manager Periode dan halaman periode; nama file `Laporan-Pemeliharaan-{kode kontrak}-{yyyy-mm}.pdf`.
- [ ] Bisa dicetak kapan saja selama periode Berjalan (pratinjau), dengan tanda "DRAF" bila periode belum berakhir.

## 3. Pemeriksaan

- [ ] Periode 28, 30, dan 31 hari tercetak tanpa terpotong.
- [ ] Half Service: arsir di hari non-layanan.
- [ ] Contoh PDF dilampirkan di catatan kerja untuk diperiksa pemilik project.
