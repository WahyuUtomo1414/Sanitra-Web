# Project Konsultan

> **Dicek ke kode:** 9 Desember 2026, commit `d86196c`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Project Konsultan memakai daftar tahap satu level yang disalin dari master tipe project. Teknis atau PPIC mengubah status tiap tahap. Progres adalah jumlah bobot tahap yang Selesai, dan progres itulah yang membuka termin.

Aturan umum seperti kendala, kunci tahap, override, dan penyelesaian ada di [project.md](project.md). Dokumen ini hanya memuat yang khusus Konsultan.

## 2. Alur

| No | Pelaku | Langkah | Hasil |
| --- | --- | --- | --- |
| 1 | PPIC | Membuat project | Tahap aktif disalin dari master, dengan tanggal bawaan periode project |
| 2 | PPIC | Menyesuaikan tahap lewat **Sunting Struktur Tahap** | Hanya sebelum ada termin yang ditagih |
| 3 | Teknis atau PPIC | **Ubah Status** tahap | Progres naik saat tahap Selesai |
| 4 | Finance | Menagih termin yang Siap Ditagih | Tahap Selesai terkunci |
| 5 | Teknis | Membuat BAST bila perlu | Tidak memengaruhi progres; lihat [bast.md](bast.md) |

## 3. Status tahap

| Kode | Label | Menambah progres |
| --- | --- | --- |
| `draft` | Belum Dimulai | Tidak |
| `on_progress` | Sedang Dikerjakan | Tidak |
| `blocked` | Terkendala | Tidak |
| `completed` | Selesai | Ya, sebesar bobotnya |

Tahap boleh berpindah ke status mana pun. Catatan wajib bila tahap menjadi Terkendala atau statusnya dimundurkan.

Status tahap Terkendala **berbeda** dari project Terkendala. Yang pertama hanya menandai satu tahap. Yang kedua berasal dari pencatatan kendala dan membekukan seluruh project.

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| K-02 | Tahap aktif disalin dari master, termasuk poin pekerjaan. Total bobot master harus 100%. | `CreateProjectFromSalesOrderService`, `CreateProjectStagesService` |
| K-03 | Progres = jumlah bobot tahap Selesai. | `RecalculateProjectProgressService` |
| K-04 | Struktur tahap bisa diubah PPIC selama belum ada termin yang ditagih. Tahap Selesai tidak bisa dihapus atau diganti bobotnya. | `ManageProjectStagesService` |
| K-05 | Total bobot harus 100% saat struktur disimpan. Bobot berupa bilangan bulat 1–100. | `ManageProjectStagesService` |
| K-08 | Memundurkan status wajib beralasan. | `UpdateProjectStageStatusService` |
| K-09 | Status Terkendala wajib bercatatan. | `UpdateProjectStageStatusService` |
| K-11 | Termin Siap Ditagih saat progres mencapai ambangnya (sama dengan BR-04). | `CheckTermReadyToBillService` |
| K-12 | Pembatalan invoice membuka kunci tahap bila tidak ada invoice aktif lain (sama dengan BR-09). | `VoidInvoiceService` |

Tanggal tahap adalah rencana. Tahap lama yang tanggalnya kosong diisi tanggal hari ini saat mulai dikerjakan atau selesai.

Dokumen lama menyebut PIC sebagai penyunting struktur tahap. Di aplikasi, haknya mengikuti izin `ManageStages`, yang dimiliki PPIC.

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Salin tahap | `app/Services/Project/CreateProjectStagesService.php` |
| Struktur tahap | `app/Services/Project/ManageProjectStagesService.php` |
| Ubah status | `app/Services/Project/UpdateProjectStageStatusService.php` |
| Tab Tahap | `app/Filament/Resources/TransProjectHds/RelationManagers/StagesRelationManager.php` |
| Master tahap | Tab Tahap Pekerjaan di `app/Filament/Resources/MsProjectTypes/` |

Izin ada di [project.md](project.md) §5.

## 6. Jebakan

- **Tabelnya sama dengan Konstruksi.** Konsultan dan Konstruksi memakai `trans_project_dt` dan `ms_project_workflow`. Perubahan untuk tahap bertingkat tidak boleh mengubah alur datar Konsultan (keputusan K1 di [konstruksi.md](konstruksi.md)).
- **`UpdateProjectStageStatusService` menolak project Konstruksi.** Jangan memakainya sebagai service umum.

## 7. Test

| Spec di `tests/e2e/flows/konsultan/` | Cakupan |
| --- | --- |
| `alur-positif.spec.ts` | Quotation sampai project, termin |
| `alur-project.spec.ts` | Struktur, status, catatan wajib, kendala, override |
| `alur-negatif.spec.ts` | Penolakan aturan |
| `akses-role.spec.ts` | Aksi per role |

## 8. Belum ada

Tidak ada pekerjaan khusus Konsultan yang tercatat terbuka.
