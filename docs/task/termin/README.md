# Template Termin (master skema termin pembayaran)

Dirancang 24 November 2026 bersama pemilik project. Acuan konsep: contoh master Term of Payment Keysoft, diringkas sesuai alur Sanitra.

## 1. Latar belakang

Skema termin di quotation hampir selalu sama dari project ke project. Saat ini termin diketik ulang satu per satu di relation manager **Skema Termin** pada quotation. Template Termin menyimpan skema yang sering dipakai, lalu Marketing cukup menekan **Pakai Template** di quotation.

## 2. Keputusan

| No | Keputusan | Alasan |
| --- | --- | --- |
| 1 | Template **disalin** ke termin quotation, bukan ditautkan. | Mengubah template tidak boleh mengubah quotation atau SO yang sudah ada. Setelah disalin, termin tetap bisa diedit manual. |
| 2 | Hanya kolom yang dipakai sistem: nama termin, persentase, threshold progres, penanda retensi, catatan. | Pemicu termin di Sanitra hanya progres project (`CheckTermReadyToBillService`). |
| 3 | Tidak ada `amount_type` (Fixed), `trigger_type` (Due Days, Manual), `threshold_type`, `anchor_event`, `is_penalty`, `default_penalty_scheme`. | Logikanya belum ada di aplikasi. "Immediate" sudah tercakup oleh threshold 0%. Bila nanti butuh pemicu "X hari setelah BAST", tambah kolom `trigger_type` bernilai bawaan `progress` agar data lama tetap benar. |
| 4 | `is_retention` hanya **penanda**. Termin retensi wajib threshold 100%. | Pada Konstruksi progres tertahan di 90% selama masa pemeliharaan, sehingga retensi baru Siap Ditagih setelah BAST II ([bisnis-type/konstruksi.md](../../riwayat/bisnis-type/konstruksi.md) §3.1). |
| 5 | Template punya **kategori** (Konsultan/Konstruksi) yang boleh kosong. Kosong = berlaku untuk semua. | Tombol Pakai Template hanya menampilkan template yang cocok dengan alur kerja tipe project quotation. |
| 6 | Support Service tidak memakai template ini. | Penagihannya bulanan per periode kontrak, bukan progres. Dibahas saat paket Support Service dibuat. |

## 3. Tabel

### 3.1 `ms_term_hd` (template)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | |
| `code` | string(50), unique | Otomatis, prefix `TOP` (`TOP0001`) |
| `name` | string(128) | Contoh: "Konstruksi DP 20 / 40 / 35 / Retensi 5" |
| `category` | string(32), nullable | Enum `ProjectCategory` |
| `notes` | text, nullable | |
| `active`, `created_by`, `updated_by`, `deleted_by`, timestamps, soft delete | | `MasterTableColumns::addAuditColumns()` |

### 3.2 `ms_term_dt` (baris termin)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | |
| `term_hd_id` | FK `ms_term_hd`, cascade | |
| `sequence` | unsigned int | Urutan; index (bukan unique, karena baris dihapus lunak) |
| `term_name` | string(128) | |
| `percentage` | unsigned tinyint | 1–100 |
| `progress_threshold` | unsigned tinyint | 0–100 |
| `is_retention` | boolean, default false | |
| `notes` | text, nullable | |
| audit columns | | |

Aturan satu template: total persentase 100%, threshold tidak boleh dobel, termin retensi wajib threshold 100%.

### 3.3 Perubahan `trans_sales_term`

Tambah `is_retention` (boolean, default false) agar penanda retensi ikut ke termin quotation dan SO. Data lama bernilai `false`.

## 4. Alur Pakai Template

1. Di quotation Draft, relation manager Skema Termin punya tombol **Pakai Template**.
2. Pilihan: template aktif yang kategorinya kosong atau sama dengan alur kerja tipe project quotation.
3. Konfirmasi: termin yang ada diganti isi template.
4. `ApplyTermTemplateService` menyalin baris template berurutan menjadi termin `sequence` 1..n (memakai ulang baris lama dengan urutan yang sama, termasuk yang sudah dihapus lunak, karena ada unique `quotation_hd_id + sequence`), menghapus lunak termin sisanya, lalu menghitung ulang nominal lewat `RecalculateQuotationService::termAmounts()`.
5. Termin tetap bisa diedit manual setelahnya. `ManageQuotationTermsService` juga menerima `is_retention`.

## 5. Akses

| Role | Template Termin |
| --- | --- |
| Super Admin, Admin | Lihat, buat, ubah, hapus |
| Marketing | Lihat (tombol Pakai Template ada di quotation) |
| Finance, Teknis, PPIC | Tidak ada |

## 6. Data awal (`TermSeeder`)

| Template | Kategori | Termin (persen @ threshold) |
| --- | --- | --- |
| Konsultan DP 30 / Pelunasan 70 | Konsultan | Uang Muka 30 @ 0, Pelunasan 70 @ 100 |
| Konsultan DP 30 / Progres 40 / Pelunasan 30 | Konsultan | Uang Muka 30 @ 0, Progres 40 @ 50, Pelunasan 30 @ 100 |
| Konstruksi DP 20 / 40 / 35 / Retensi 5 | Konstruksi | Uang Muka 20 @ 0, Progres 1 40 @ 50, Progres 2 35 @ 90, Retensi 5 @ 100 |
| Konstruksi DP 30 / 65 / Retensi 5 | Konstruksi | Uang Muka 30 @ 0, Progres 65 @ 90, Retensi 5 @ 100 |

## 7. Checklist

- [x] Migration `ms_term_hd`, `ms_term_dt`, kolom `is_retention` di `trans_sales_term`
- [x] Model `MsTermHd`, `MsTermDt`, prefix `AutoCodePrefix::MsTerm`
- [x] Resource Filament **Template Termin** (Master Data) dengan repeater baris termin dan validasi
- [x] Policy dan permission di `RoleSeeder`
- [x] `ApplyTermTemplateService` dan tombol Pakai Template di quotation; toggle Retensi di form termin
- [x] `TermSeeder` (4 template) dipanggil dari `SanitraMasterSeeder`
- [x] E2E master (`resources/ms-term.spec.ts`) dan transaksi (Pakai Template di quotation)

## 8. Perintah database (dijalankan pemilik project)

```sh
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan db:seed --class=TermSeeder
```
