# Sales Order dan Termin

> **Dicek ke kode:** 9 Desember 2026, commit `9b01601`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Sales Order (SO) dibuat otomatis saat quotation disetujui dan langsung Berjalan; tidak ada tahap menunggu DP. SO menyimpan salinan item dan nilai quotation, dan menjadi induk satu project serta semua invoice.

Termin adalah bagian tagihan. Konsultan dan Konstruksi menagih saat progres project mencapai ambang termin. Support Service menagih saat periode bulanannya mulai.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | Sistem | Quotation disetujui | SO Berjalan, item disalin, termin diikat ke SO dan menjadi Menunggu |
| 2 | PPIC | Membuat project dari SO | Termin berambang 0% menjadi Siap Ditagih |
| 3 | Sistem | Progres project naik atau periode layanan mulai | Termin yang memenuhi syarat Siap Ditagih, email ke Finance |
| 4 | Finance | Membuat invoice dan mengonfirmasi pembayaran | Termin Sudah Ditagih, lalu Lunas |
| 5 | Sistem | Project Selesai dan semua termin Lunas | SO Selesai |

**Tutup manual.** Super Admin bisa menutup SO kapan saja selama tidak ada invoice Belum Dibayar. Project yang Berjalan atau Terkendala menjadi Dibatalkan, dan kontrak layanan yang Aktif menjadi Berakhir. Status SO mengikuti project: Selesai bila project sudah Selesai, selain itu Dibatalkan.

## 3. Status

| Objek | Dari | Ke | Pemicu |
| --- | --- | --- | --- |
| SO | – | `open` Berjalan | Quotation disetujui |
| SO | Berjalan | `closed` Selesai | Otomatis (`CompleteProjectService`) atau tutup manual (`CloseOrderService`) |
| Termin | – | `draft` Draft | Disusun di quotation |
| Termin | Draft | `pending` Menunggu | SO dibuat |
| Termin | Menunggu | `ready_to_bill` Siap Ditagih | Progres ≥ ambang, atau periode layanan mulai |
| Termin | Siap Ditagih | `invoiced` Sudah Ditagih | Invoice dibuat |
| Termin | Sudah Ditagih | `paid` Lunas | Pembayaran dikonfirmasi |
| Termin | Sudah Ditagih | `ready_to_bill` Siap Ditagih | Invoice dibatalkan |

SO Selesai punya alasan `completed` (Selesai) atau `manual` (Dibatalkan). Pada tutup manual alasannya ditentukan dari status project, tidak dipilih (`CloseOrderService::closeReasonFor()`, keputusan 10 Desember 2026).

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| BR-02 | Nominal termin berasal dari grand total, sudah termasuk perlakuan PPN. Setelah SO dibuat, nominal tidak berubah. | `RecalculateQuotationService`, `CreateSalesOrderFromQuotationService` |
| BR-04 | Termin Siap Ditagih bila progres ≥ ambang dan tidak ada di invoice aktif. | `CheckTermReadyToBillService` |
| BR-13 | SO selesai otomatis bila project Selesai dan semua termin Lunas. Super Admin bisa menutup manual. | `CompleteProjectService`, `CloseOrderService` |
| BR-15 | SO langsung Berjalan. Ambang 0% opsional dan Siap Ditagih saat project dibuat. | `CreateSalesOrderFromQuotationService`, `CreateProjectFromSalesOrderService` |
| BR-16 | Termin disusun di quotation. Setelah SO ada, termin tidak bisa diubah, termasuk dari halaman SO. | `ManageQuotationTermsService` |
| BR-17 | Satu quotation, satu SO, satu project. | `CreateSalesOrderFromQuotationService`, `CreateProjectFromSalesOrderService` |

Yang bisa diubah di SO hanya catatan. SO tidak bisa dibuat atau dihapus dari halaman.

### Skema termin

- Persentase 0,01–100 dengan maksimal 2 angka desimal, dan totalnya 100%. Dokumen lama menyebut bilangan bulat; itu tidak berlaku lagi.
- Ambang progres 0–100, bilangan bulat, dan tidak boleh sama antartermin.
- Termin retensi wajib berambang 100%. Penanda retensi tidak punya pengaruh lain. Pada Konstruksi, retensi baru bisa ditagih setelah tahap pemeliharaan selesai.
- Support Service: minimal 12 termin. Ambang disimpan 0, retensi `false`, dan keduanya tidak dipakai.

### Template termin

Master **Template Termin** menyimpan skema yang sering dipakai.

- **Pakai Template** menyalin isi template dan **mengganti semua termin** quotation Draft. Template tidak ditautkan, jadi perubahan template tidak mengubah quotation lama.
- Template tanpa kategori berlaku untuk semua alur kerja. Template berkategori hanya muncul untuk alur yang sama.
- Data awal (`TermSeeder`) berisi dua template Konsultan, dua Konstruksi, dan satu Support Service 12 bulan.

Alasan rancangan ini dicatat di [task/termin/README.md](../task/termin/README.md) §2.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Service | `app/Services/SalesOrder/`; `TermScheduleRules` dan `ApplyTermTemplateService` di `app/Services/Quotation/` |
| Hitung persentase | `app/Support/Terms/TermPercentage.php` |
| Model dan tabel | `TransSalesOrderHd`, `TransSalesOrderDt`, `TransSalesTerm` (`trans_sales_term`), `MsTermHd` (`ms_term_hd`), `MsTermDt` (`ms_term_dt`) |
| Enum | `Status/OrderStatus`, `Status/OrderCloseReason`, `Status/TermStatus` |
| Halaman | `app/Filament/Resources/TransSalesOrderHds/`, `app/Filament/Resources/MsTermHds/` |

| Izin | Role selain Super Admin |
| --- | --- |
| `ViewAny`, `View` `:TransSalesOrderHd` | Marketing, Finance, Teknis, PPIC |
| `Update:TransSalesOrderHd` (catatan) | Marketing, Finance |
| `Close:TransSalesOrderHd` | Tidak ada |
| Kelola `MsTermHd` | Admin; Marketing hanya melihat |

## 6. Jebakan

- **Termin tidak turun lagi dari Siap Ditagih.** `CheckTermReadyToBillService` hanya menaikkan status. Bila progres turun di bawah ambang, termin yang sudah Siap Ditagih tetap begitu.
- **Support Service dilewati `CheckTermReadyToBillService`.** Terminnya hanya diaktifkan `ActivateServicePeriodsService`. Tanpa pengecualian ini semua termin langsung siap, karena ambangnya 0.
- **Tombol Test Email di halaman SO mengirim email sungguhan** ke karyawan Finance, PPIC, dan Teknis. Tombol ini hanya terlihat oleh Super Admin.
- **Menutup SO harus ikut mengakhiri kontrak layanan** (`93a8fce`).

## 7. Test

| Spec di `tests/e2e/` | Cakupan |
| --- | --- |
| `flows/konsultan/alur-positif.spec.ts` | Ambang 0%, dua termin dalam satu invoice |
| `flows/konsultan/alur-project.spec.ts` | Penutupan otomatis dan manual |
| `flows/konsultan/alur-negatif.spec.ts` | Invoice belum lunas menahan penutupan SO, satu SO satu project |
| `flows/support-service/periode-tagihan.spec.ts` | Termin bulanan |
| `resources/ms-term.spec.ts` | Validasi dan pemakaian template |

## 8. Belum ada

- Perubahan nilai atau termin setelah SO dibuat (adendum).
- Pemicu termin selain progres dan periode layanan, misalnya "X hari setelah BAST".
