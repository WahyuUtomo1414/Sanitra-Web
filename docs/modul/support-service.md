# Support Service

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Support Service adalah pemeliharaan IPAL bulanan dengan kontrak minimal 12 bulan. Satu project punya satu kontrak layanan, dan kontrak itu dibagi menjadi periode per bulan kalender. Setiap periode terhubung ke satu termin Sales Order, yang **ditagih di awal bulan**.

Operator mengisi Lembar Kerja Harian (LKH) dari HP, Supervisor memeriksanya, dan Teknis menutup periode dengan Laporan Pemeliharaan yang sudah ditandatangani. Support Service tidak memakai tahap, planning, Kurva S, maupun BAST.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Marketing | Membuat quotation bertipe Support Service dengan termin bulanan | Setelah disetujui, Sales Order Berjalan |
| 2 | PPIC | Membuat project dari Sales Order | Project Berjalan, tanpa tahap |
| 3 | Teknis | Membuat kontrak layanan: lokasi, jenis layanan, masa kontrak, operator, supervisor | Semua periode dibuat sekaligus; periode yang bulannya sudah mulai langsung Berjalan |
| 4 | Penjadwal, 00:10 setiap hari | Mengaktifkan periode yang tanggal mulainya sudah tiba | Periode Berjalan, termin Siap Ditagih, email ke Finance |
| 5 | Finance | Membuat invoice dan mengonfirmasi pembayaran | Lihat [invoice-pembayaran.md](invoice-pembayaran.md) |
| 6 | Operator | Mengisi dan mengirim LKH pada hari layanan | LKH Dikirim |
| 7 | Supervisor | Memverifikasi, atau menolak dengan alasan | LKH Diverifikasi atau Ditolak |
| 8 | Teknis | Setelah bulan berakhir: mencetak Laporan Pemeliharaan, meminta tanda tangan, mengunggahnya, lalu menutup periode | Periode Ditutup, progres project naik |
| 9 | Sistem | Semua periode ditutup | Kontrak Berakhir. Project dan Sales Order ikut selesai bila syaratnya terpenuhi ([project.md](project.md)) |

**Layanan ditangguhkan.** Finance mencatat kendala untuk tunggakan, Teknis untuk kendala lapangan. Selama ada kendala terbuka, project Terkendala dan LKH tidak bisa diisi atau diperiksa. Periode dan termin tetap berjalan. Tidak ada penangguhan otomatis berdasarkan jumlah bulan tunggakan.

## 3. Status

| Objek | Dari | Ke | Pemicu |
| --- | --- | --- | --- |
| Kontrak | – | `active` Aktif | Kontrak dibuat |
| Kontrak | Aktif | `ended` Berakhir | Periode terakhir ditutup, atau Sales Order ditutup manual |
| Periode | – | `scheduled` Terjadwal | Kontrak dibuat |
| Periode | Terjadwal | `running` Berjalan | Tanggal mulai tiba dan kontrak Aktif |
| Periode | Berjalan | `closed` Ditutup | Laporan bertanda tangan diunggah |
| LKH | – | `draft` Draft | Operator membuka LKH hari ini |
| LKH | Draft atau Ditolak | `submitted` Dikirim | Operator mengirim |
| LKH | Dikirim | `verified` Diverifikasi | Supervisor memverifikasi |
| LKH | Dikirim | `rejected` Ditolak | Supervisor menolak dengan alasan |

Status kontrak hanya Aktif dan Berakhir. Perpanjangan memakai quotation, Sales Order, project, dan kontrak baru (keputusan 10 Desember 2026); kontrak lama berakhir seperti biasa. Status `extended` (Diperpanjang) yang tidak pernah dipakai dihapus dari enum 16 Desember 2026.

Status bayar periode tidak disimpan. `TransServicePeriod::paymentLabel()` membacanya dari termin dan invoice: Belum Ditagih, Belum Dibayar, atau Lunas.

## 4. Aturan bisnis

Kode `SS-xx` dibuat untuk dokumen ini; dokumen lama tidak memberi nomor.

### Kontrak dan periode

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| SS-01 | Kontrak hanya untuk project Support Service yang Berjalan. Satu project satu kontrak, termasuk kontrak yang sudah dihapus (soft delete). | `CreateServiceContractService` |
| SS-02 | Pelaksanaan mulai tanggal 1, berakhir di akhir bulan, minimal 12 bulan, dan tidak boleh mulai sebelum bulan tanggal kontrak. | `ServicePeriodPlanner::validateDates()` |
| SS-03 | Jumlah termin Sales Order harus sama dengan jumlah bulan kontrak. Periode ke-n memakai termin ke-n. | `ServicePeriodPlanner::orderTerms()` |
| SS-04 | Full Service berarti setiap hari. Half Service memakai hari pilihan, minimal 1 hari per minggu. | `CreateServiceContractService::normalizeServiceDays()` |
| SS-05 | Minimal satu operator, tepat satu operator utama, dan tidak boleh dobel. Operator dan supervisor harus karyawan aktif dengan jabatan yang sesuai; supervisor opsional. | `CreateServiceContractService` |
| SS-06 | Operator diganti dengan mengakhiri tugasnya, bukan dihapus, supaya LKH lama utuh. Operator utama baru bisa diakhiri setelah ada penggantinya. | `ManageContractOperatorsService` |
| SS-07 | Tanggal pelaksanaan dan jenis layanan hanya bisa diubah selama semua periode masih Terjadwal; periodenya lalu dibuat ulang. Lokasi, hari Half Service, supervisor, dan catatan tetap bisa diubah. | `UpdateServiceContractService` |
| SS-08 | Tagih di awal: termin menjadi Siap Ditagih saat periode mulai, juga ketika project Terkendala. | `ActivateServicePeriodsService` |

Pilihan operator dan supervisor di form dibatasi ke perusahaan project. Batas perusahaan ini hanya ada di form; service hanya memeriksa jabatan dan status aktif.

### LKH

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| SS-09 | LKH hanya bisa dibuka pada tanggalnya sendiri, tidak mundur atau maju. Hari yang terlewat dibiarkan tanpa LKH. Berlaku juga untuk Super Admin. | `DailyReportGuard::ensureToday()` |
| SS-10 | Draft yang tanggalnya sudah lewat terkunci, tampil sebagai **Tidak Diisi**, dan dihitung sebagai hari tanpa LKH. Status di database tetap `draft`. LKH Ditolak tetap bisa diperbaiki di hari lain selama periodenya Berjalan, karena sudah pernah dikirim tepat waktu. | `DailyReportGuard::isFillingClosed()` |
| SS-11 | LKH butuh kontrak Aktif, project Berjalan, periode Berjalan, hari layanan, dan operator yang sedang bertugas. | `StartDailyReportService`, `DailyReportGuard` |
| SS-12 | Satu LKH per kontrak per tanggal. Bila sudah ada, LKH yang ada yang dibuka. | `StartDailyReportService`, unique di database |
| SS-13 | Hanya operator yang mengisi LKH itu (atau Super Admin) yang bisa mengubahnya. | `DailyReportGuard::ensureOwner()` |
| SS-14 | Daftar pekerjaan disalin dari master saat LKH dibuka. Perubahan master tidak mengubah LKH yang sudah ada. | `StartDailyReportService` |
| SS-15 | Saat dikirim, semua baris wajib punya kondisi (N/K/R) dan status (S/B). Keterangan wajib untuk Kurang dan Rusak. | `SubmitDailyReportService` |
| SS-16 | Hanya LKH Dikirim yang bisa diperiksa. Penolakan wajib beralasan dan mencatat penolaknya. | `ReviewDailyReportService` |

Kode isian: **N** Normal, **K** Kurang, **R** Rusak; **S** Sudah dikerjakan, **B** Belum dikerjakan. Bagian pekerjaan: A Pemeliharaan Bak, B Pemeliharaan Peralatan, C Analisa Lab, D Lain-lain. Bagian D diisi operator sendiri, bukan dari master.

### Tutup periode dan laporan

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| SS-17 | Periode ditutup setelah bulannya berakhir, berurutan, dan wajib ada laporan bertanda tangan. | `CloseServicePeriodService` |
| SS-18 | Penutupan periode mengunci semua LKH di periode itu. | `DailyReportGuard::ensurePeriodRunning()` |
| SS-19 | Laporan hanya memuat LKH Diverifikasi. Tanpa LKH terverifikasi, barisnya diambil dari master aktif sebagai laporan kosong. Halaman **Lihat Laporan** dan PDF **Cetak Laporan** memakai data yang sama. | `BuildMaintenanceReportService` |
| SS-20 | Progres project = periode Ditutup ÷ jumlah periode. | `RecalculateProjectProgressService` |

### Kendala dan pengingat

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| SS-21 | Kendala dicatat Finance atau Teknis dan hanya diselesaikan oleh role pembuatnya. Super Admin selalu boleh. | `ProjectIssueAccess` |
| SS-22 | Pengingat perpanjangan dikirim ke email karyawan semua Marketing, satu kali per kontrak, mulai 3 bulan sebelum kontrak berakhir. | `SendRenewalRemindersService` |

Keputusan yang berbeda dari SRS (periode bulan kalender, tagih di awal, laporan mengikuti LKH) dicatat di [srs.md](../srs.md) §3.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/ServiceContract/` |
| Model | `TransServiceContract`, `TransServiceContractOperator`, `TransServicePeriod`, `TransServiceDailyHd`, `TransServiceDailyDt`, `MsServiceChecklistHd`, `MsServiceChecklistDt` |
| Enum | `ServiceType`, `ServiceCondition`, `ServiceWorkStatus`, `ServiceChecklistSection`, dan `Status/Service*Status` |
| Kontrak, operator, periode | `app/Filament/Resources/TransServiceContracts/`, slug `service-contracts` |
| Daftar dan pemeriksaan LKH | `app/Filament/Resources/TransServiceDailyHds/`, slug `service-daily-reports`. Halaman Lihat menampilkan LKH seperti lembar kertas (A → 1 → a, kolom N K R dan S B, Dikerjakan / Diperiksa oleh), kartu per grup di HP: `BuildDailyReportSheetService` dan view `trans-service-daily-hds/sheet` |
| Lihat Laporan Pemeliharaan | `TransServiceContracts/Pages/ViewMaintenanceReport.php`, URL `service-contracts/{kontrak}/laporan/{periode}`; tombol Lihat Laporan di daftar periode. Periode Terjadwal atau milik kontrak lain menghasilkan 404 |
| Isi LKH (tampilan HP) | `app/Filament/Pages/ServiceDailyReportPage.php`, slug `lkh` |
| Master Daftar Pekerjaan IPAL | `app/Filament/Resources/MsServiceChecklistHds/` |
| Widget | `ServiceComplianceTable` (Teknis, Supervisor), `OperatorDailyReportsWidget` (Operator) |
| Perintah terjadwal | `service:activate-periods` 00:10, `service:renewal-reminders` 07:00 |
| Tabel | [ERD](../diagram/erd.md) §6; rancangan awal di [task/support-service/01-tabel.md](../task/support-service/01-tabel.md) |

| Izin | Role selain Super Admin |
| --- | --- |
| `Create`, `Update`, `ClosePeriod` `:TransServiceContract` | Teknis |
| `ViewAny`, `View` `:TransServiceContract` | Teknis, PPIC, Marketing, Finance, Supervisor |
| `Fill:TransServiceDailyHd` | Operator |
| `Verify:TransServiceDailyHd` | Supervisor |
| `ViewAny`, `View` `:TransServiceDailyHd` | Teknis, Supervisor, Operator (hanya LKH miliknya) |
| Kelola `MsServiceChecklistHd` | Admin |

Teknis hanya melihat kontrak dan LKH project perusahaannya (`ProjectCompanyScope`). Supervisor tidak dibatasi perusahaan atau kontrak.

Foto LKH disimpan di `ms_document` (`ref_type = service_daily`), maksimal 10 MB. Laporan bertanda tangan ada di disk `local`, folder `documents/service-period/<id>`.

## 6. Jebakan

- **Tanpa cron, bulan baru tidak berjalan.** Periode tidak aktif, termin tidak Siap Ditagih, dan LKH bulan baru ditolak. Lihat [deployment.md](../panduan/deployment.md).
- **LKH yang belum diperiksa saat periode ditutup ikut terkunci** dan tidak masuk laporan. Modal Tutup Periode menampilkan jumlahnya (`a54baed`).
- **Menutup Sales Order harus ikut mengakhiri kontrak.** Dulu kontrak tetap Aktif dan terminnya terus menjadi Siap Ditagih (`93a8fce`).
- **Menyelesaikan kendala terakhir harus mengecek ulang penyelesaian project.** Dulu project bisa tertahan Berjalan (`6e83081`).
- **Safari mengabaikan tinggi minimum dropdown bawaan.** Pilihan kontrak di Isi LKH memakai tampilan sendiri setinggi 44 px (`618ba43`).

## 7. Test

Semua spec ada di `tests/e2e/flows/support-service/`, kecuali yang disebut lain.

| Spec | Cakupan |
| --- | --- |
| `alur.spec.ts` | Kontrak sampai laporan, layanan ditangguhkan, akses Operator dan Supervisor |
| `kontrak-lkh-negatif.spec.ts` | Isian kontrak yang salah, Half Service, hari layanan |
| `periode-tagihan.spec.ts` | Tutup periode, tagihan bulanan, status bayar |
| `dashboard-kepatuhan.spec.ts` | Widget kepatuhan per role |
| `tampilan-mobile.spec.ts` | Tampilan layar kecil dan sedang |
| `tests/e2e/resources/ms-service-checklist.spec.ts` | Master daftar pekerjaan dan tampilan LKH |

`tests/simulasi/support-service-setahun.php` mensimulasikan satu tahun layanan di SQLite sementara. **Skrip ini belum mengikuti aturan sekarang:** isinya masih mengharapkan LKH susulan sampai 3 hari ke belakang dan Half Service tepat 3 hari, jadi hasilnya tidak bisa dipakai sebelum disesuaikan dengan SS-04 dan SS-09.

Satu kontrak penuh 12 bulan, termasuk perintah terjadwal dan email pengingat perpanjangan, diuji di `flows/real-case/support-service.spec.ts`.

## 8. Belum ada

- **BAST untuk kontrak layanan.** Sementara tidak dipakai (keputusan 6 Desember 2026), padahal disebut di Penawaran Tambahan.
- **Konfirmasi pelanggan** soal tagihan selama layanan ditangguhkan. Yang berjalan sekarang adalah keputusan sementara pemilik project.
