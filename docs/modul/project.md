# Project: aturan yang sama di semua tipe

> **Dicek ke kode:** 9 Desember 2026, commit `d86196c`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Project dibuat PPIC dari Sales Order yang Berjalan. Cara kerjanya ditentukan **alur kerja** tipe project (`ms_project_type.category`), bukan nama tipenya:

| Alur kerja | Cara mencatat pekerjaan | Dokumen |
| --- | --- | --- |
| Konsultan | Tahap datar dengan status | [konsultan.md](konsultan.md) |
| Konstruksi | Planning dulu, lalu tahap dua level yang dicentang | [konstruksi.md](konstruksi.md) |
| Support Service | Kontrak layanan, periode bulanan, LKH | [support-service.md](support-service.md) |

Dokumen ini memuat yang berlaku untuk semuanya: pembuatan project, status, progres, kendala, kunci tahap, override, dan log.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | PPIC | Membuat project: nama, PIC, tanggal mulai dan selesai | Project Berjalan. Email ke PPIC, Teknis, dan PIC |
| 2 | Teknis atau PPIC | Melaporkan pekerjaan sesuai alur kerja | Progres dihitung ulang, termin diperiksa |
| 3 | Lihat §4 | Mencatat kendala bila pekerjaan terhambat | Project Terkendala, progres dibekukan |
| 4 | Lihat §4 | Menyelesaikan kendala dengan catatan | Project Berjalan lagi bila tidak ada kendala lain |
| 5 | Sistem | Progres mencapai 100% | Project Selesai |
| 6 | Sistem | Project Selesai dan semua termin Lunas | Sales Order Selesai |

## 3. Status

| Dari | Ke | Pemicu |
| --- | --- | --- |
| – | `on_progress` Berjalan | Project dibuat |
| Berjalan | `blocked` Terkendala | Kendala dicatat |
| Terkendala | `on_progress` Berjalan | Kendala terbuka terakhir diselesaikan |
| Berjalan | `completed` Selesai | Progres 100%. **Tidak menunggu pembayaran** |
| Berjalan atau Terkendala | `cancelled` Dibatalkan | Sales Order ditutup manual |

Status kendala: `open` Terbuka, lalu `resolved` Terselesaikan. Kendala yang selesai tidak bisa dibuka lagi.

## 4. Aturan bisnis

Kode `K-xx` berasal dari rancangan Konsultan dan berlaku umum, kecuali disebut lain.

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| K-01 | Project hanya dari Sales Order Berjalan yang belum punya project. | `CreateProjectFromSalesOrderService` |
| K-06 | Saat invoice dibuat, semua tahap Selesai dikunci. | `CreateInvoiceFromTermsService` |
| K-07 | Tahap terkunci hanya bisa diubah Super Admin lewat override dengan alasan. | `OverrideLockedStageService` |
| K-10, BR-10 | Log monitoring hanya bisa ditambah. Model menolak ubah dan hapus. | `TransProjectMonitoring` |
| K-13 | Project Selesai pada progres 100%. Sales Order Selesai bila semua termin juga Lunas. | `CompleteProjectService` |
| K-14, K-22 | Menutup Sales Order manual membatalkan project yang Berjalan atau Terkendala. | `CloseOrderService` |
| K-15 | Pekerjaan tambahan yang signifikan dibuat sebagai Sales Order baru. | Kebijakan; tidak dijaga kode |
| K-16 | Setelah project dibuat, email dikirim ke PPIC, Teknis, dan PIC. Teknis hanya dari perusahaan project. | `CreateProjectFromSalesOrderService` |
| K-17 | Kendala hanya untuk project Berjalan atau Terkendala. | `OpenProjectIssueService` |
| K-18 | Selama Terkendala, tahap, struktur, planning, dan override dibekukan. Invoice dan pembayaran tetap jalan. | `ProjectMutation::ensureRunning()` |
| K-19 | Konsultan dan Konstruksi: kendala dicatat Teknis atau PPIC dan diselesaikan PPIC. Support Service punya aturan sendiri (SS-21). Catatan penyelesaian wajib. | `ProjectIssueAccess`, `ResolveProjectIssueService` |
| K-20 | Project kembali Berjalan setelah kendala terbuka terakhir selesai. | `ResolveProjectIssueService` |
| K-21 | Kendala yang sudah selesai tidak bisa diselesaikan ulang atau dibuka kembali. | `ResolveProjectIssueService` |

Aturan yang tidak punya kode lama:

- **Batas termin lunas** (keputusan pemilik project, 6 Desember 2026). Progres tidak boleh turun di bawah ambang termin yang sudah Lunas, termasuk lewat override (`ProjectMutation::ensureNotBelowPaidTerms()`). Finalisasi revisi planning belum memeriksanya; lihat §6.
- **PIC** harus karyawan aktif dari perusahaan penerbit.
- **Project Selesai atau Dibatalkan** tidak bisa diubah, termasuk tahapnya dan lewat override.
- **Teknis** hanya melihat project perusahaannya (keputusan 6 Desember 2026). Teknis tanpa data karyawan tidak melihat project apa pun. Pengguna yang juga punya role Super Admin, Admin, Marketing, Finance, atau PPIC melihat semuanya (`ProjectCompanyScope`).

### Dua kolom progres

| Kolom | Tipe | Dipakai untuk |
| --- | --- | --- |
| `progress_percentage` | Bilangan bulat, dibulatkan ke bawah | Ambang termin dan penyelesaian project |
| `progress_exact` | Desimal 2 angka | Tampilan dan urutan tabel |

Keduanya diisi `RecalculateProjectProgressService`. Jangan memakai `progress_exact` untuk keputusan tagihan.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/Project/`; kunci baris, log, dan pemeriksaan bersama di `ProjectMutation` |
| Model | `TransProjectHd`, `TransProjectDt` (tahap), `TransProjectIssue`, `TransProjectMonitoring` |
| Enum | `ProjectCategory`, `ProjectMonitoringLogType`, `Status/ProjectStatus`, `Status/ProjectStageStatus`, `Status/ProjectIssueStatus` |
| Halaman | `app/Filament/Resources/TransProjectHds/`, slug `projects` |
| Lampiran kendala | `ms_document` (`ref_type = project_issue`), disk `local` |

Urutan di setiap service yang mengubah tahap:

1. `ProjectMutation::lockProject()` mengunci Sales Order, lalu project.
2. `ProjectMutation::ensureRunning()`.
3. Ubah tahap.
4. `RecalculateProjectProgressService`.
5. `ProjectMutation::ensureNotBelowPaidTerms()` bila progres bisa turun.
6. `ProjectMutation::record()` menulis log.
7. `CheckTermReadyToBillService`, lalu `CompleteProjectService`.

| Izin `:TransProjectHd` | Role selain Super Admin |
| --- | --- |
| `ViewAny`, `View` | Marketing, Finance, Teknis, PPIC, Supervisor |
| `Create`, `Update`, `ManageStages`, `ManagePlanning`, `ResolveIssue` | PPIC |
| `UpdateStageStatus`, `CreateIssue` | Teknis, PPIC |
| `Override` | Tidak ada |

## 6. Jebakan

- **Revisi planning bisa melewati batas termin lunas.** `FinalizeProjectPlanningService` menghitung ulang progres tanpa memanggil `ensureNotBelowPaidTerms()`. Contoh: menambah sub-pekerjaan ke tahap yang sudah selesai menurunkan progres. Temuan ini berasal dari pembacaan kode, belum dicoba di aplikasi, dan dicatat di [status.md](../status.md).
- **Jangan membandingkan nama tipe project.** Pakai `isConstruction()`, `isSupportService()`, atau `ProjectCategory`.
- **Progres 100% bisa tercapai saat Terkendala** pada Support Service. Karena itu penyelesaian kendala memeriksa ulang `CompleteProjectService` (`6e83081`).
- **Nomor urut tahap yang dihapus tetap terpakai** oleh unique `project_hd_id + sequence`. Pindahkan semua baris ke nomor sementara sebelum mengurutkan ulang.

## 7. Test

| Spec di `tests/e2e/` | Cakupan |
| --- | --- |
| `resources/trans-project-hd.spec.ts` | Pembuatan project dan akses |
| `flows/konsultan/alur-project.spec.ts` | Tahap, kendala, override, penutupan |
| `flows/konsultan/alur-negatif.spec.ts` | K-01, K-03, K-18 |
| `flows/konstruksi/pelaksanaan.spec.ts` | Kunci invoice, batas termin lunas, kendala |

## 8. Belum ada

- **Log pekerjaan ulang (BR-08).** Jenis log `rework` ada di enum, tetapi tidak ada layar atau service yang membuatnya.
