# Strategi Testing — Per Halaman Resource

> **Arsip, bukan acuan.** Digantikan [testing-e2e.md](../../panduan/testing-e2e.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

Lihat index di [`playwright-strategy.md`](playwright-strategy.md) untuk konteks stack & environment.

Urutan prioritas: **Master data dulu, baru Transaksi** — resource transaksi bergantung pada master data (item, client, dll) sudah benar duluan.

## 0. Pola UI nyata yang sudah terverifikasi (dari `MsUnit` & `MsItemCategory`)

Ditemukan dengan cara probing langsung ke app (bukan nebak) saat menulis 2 test resource pertama — berlaku untuk resource Filament lain yang pakai konvensi sama (cek ulang per resource, jangan asumsi buta):

- UI 100% Bahasa Indonesia. Tombol: "Buat `<Label>`" (create, di halaman list), "Simpan" (bukan "Simpan perubahan", di halaman edit), "Buat" + "Buat & buat lainnya" + "Batal" (di halaman create). Notifikasi sukses: **"Data berhasil dibuat"**, **"Data berhasil disimpan"**, **"Data berhasil dihapus"** — konsisten di semua resource standar Filament (bukan per-resource custom text).
- Setelah **Create** sukses → redirect ke halaman **View** (`Lihat <Label>`), bukan ke Edit atau List.
- Setelah **Edit/Simpan** sukses → **tetap di halaman Edit** (tidak redirect), form tetap terbuka untuk edit lanjutan.
- Row actions di tabel **bukan dropdown "Open actions"** — tiap aksi (`Lihat`/`Ubah`/`Hapus`) adalah link/button terpisah langsung di cell "Aksi". Role yang read-only (misal Marketing di `MsItemCategory`) cuma punya `Lihat`, tanpa `Ubah`/`Hapus` sama sekali (bukan disabled, tapi tidak ada).
- Delete pakai modal konfirmasi: `getByRole('alertdialog', { name: 'Hapus <Label>' })`, isinya tombol **"Batal"** dan **"Hapus"** (dua tombol literal "Hapus" di halaman — satu di row, satu di modal — harus discope ke dalam `alertdialog` biar tidak ambigu).
- Field `Select`/dropdown Filament untuk enum (misal `Tipe` di `MsUnit`) dirender sebagai **native `<select>`** (`role: combobox`), bukan custom listbox — pakai `selectOption({ label: '...' })`, bukan klik buka dropdown lalu klik opsi.
- Field kode auto-generate (misal `MsItemCategory.code`) di form create: `TextInput` dengan `disabled()` + `dehydrated(false)` — di UI tampil sebagai textbox disabled dengan placeholder "Akan di-generate otomatis saat disimpan". Assert `toBeDisabled()`, jangan coba isi.
- Halaman 403 Filament: `heading "403"` + `text "Forbidden"` (bukan redirect ke halaman lain atau pesan custom).
- Role tanpa akses menu (ViewAny ditolak): link resource itu memang **hilang total** dari sidebar, bukan ada-tapi-disabled.

- **Select/combobox searchable (misal "Tipe Project") bisa bikin tombol submit sempat `disabled` sementara Livewire proses pilihan** — jangan langsung klik submit setelah `selectOption()`/pilih opsi, tunggu dulu tombolnya `toBeEnabled()`. Pola ini sudah diterapkan generik di `master-resource.ts`.
- **Upload file (`setInputFiles`) itu async** — Livewire upload file ke server duluan sebelum form sempat di-submit; klik submit langsung sesudah `setInputFiles()` race dan gagal validasi "The file field is required." Tunggu indikator "Pengunggahan selesai" dulu (`.first()` karena teksnya muncul 2x di DOM — status utama + assistive text).

**Gotcha infra penting (lihat `playwright-strategy.md` §2.1 untuk detail lengkap, termasuk insiden besar 6 November 2026):**
- Rate limiter login: maksimal 5 percobaan/60 detik per IP (bukan per akun) — jangan run `test:e2e` dua kali berturut-turut dalam <60 detik.
- `workers: 1` wajib di config — server dev lokal tidak tahan concurrent load, 2+ worker bikin notifikasi toast flaky (hilang/duplikat).
- **Server "isolated" (`tests/e2e/start-server.sh`) bisa diam-diam nulis ke MySQL asli / pakai DB kosong / salah locale / permission super_admin tidak lengkap / upload file gagal 500** — semua sudah di-fix di script-nya, tapi kalau script ini diubah lagi, verifikasi ulang dengan cara: matikan server, jalankan manual (`bash tests/e2e/start-server.sh`), lalu `ps eww -p <pid>` untuk cek env var apa saja yang BENERAN diterima proses server (bukan cuma yang di-`export` di script) — jangan asumsikan `export` di bash script otomatis sampai ke proses yang benar-benar handle HTTP request.
- Kalau menulis test baru dan tidak yakin label/behavior sebenarnya, **jangan nebak** — buat test probe sementara yang sengaja gagal (`expect(page.getByText('__force_fail__')).toBeVisible()`) untuk dump accessibility snapshot halaman asli ke `test-results/.../error-context.md`, baca dari situ, baru tulis assertion final. Hapus file probe setelah selesai.

## 1. Checklist generik per resource

Checklist ini berlaku untuk tiap resource Filament (baik master maupun transaksi), ditest di file `resources/<nama-resource>.spec.ts`:

1. **List/Table**
   - Halaman index ter-load (`/dashboard/<resource-slug>`), tabel tampil tanpa error.
   - Kolom-kolom utama tampil dengan data yang benar.
   - Search (global search box) jalan dan filter hasil sesuai keyword.
   - Filter (kalau resource punya `TableFilter`) jalan dan hasil sesuai kondisi filter.
   - Pagination jalan kalau data > 1 halaman.
2. **Create**
   - Tombol "New"/"Tambah" membuka form create.
   - Submit form kosong → validasi field wajib muncul, tidak submit.
   - Submit form valid → sukses, notification muncul, record baru muncul di list.
3. **View/Edit**
   - Buka detail/edit record, data ter-load benar di form.
   - Ubah field, simpan → perubahan ter-reflect di list & detail.
4. **Delete / Soft Delete**
   - Tombol delete memunculkan konfirmasi dialog.
   - Setelah konfirmasi, record hilang dari list (atau masuk ke trashed kalau soft delete), notification muncul.
   - Kalau resource support restore (soft delete), test restore juga.
5. **Permission per role**
   - Role tanpa akses: menu resource tidak muncul di sidebar, dan akses langsung via URL menghasilkan 403/redirect.
   - Role dengan akses terbatas (misal hanya `ViewAny`+`View`): tombol Create/Edit/Delete tidak muncul.
   - Role dengan akses penuh: semua tombol relevan muncul dan berfungsi.
6. **Field/behavior khusus resource**
   - Auto-generate code (`GenerateCodeService`) — field kode muncul otomatis saat create, format sesuai pola resource tersebut.
   - Money mask input (lihat memory `feedback_filament_money_mask`) — input angka Rupiah ter-format benar, tidak ada mask loop.
   - Computed/derived field (misal total dari item lines) — update otomatis saat input berubah.

## 2. Resource Master Data (prioritas pertama)

Daftar resource master (`app/Filament/Resources/`), semua role punya campuran akses berbeda sesuai `docs/permision.md` §6:

| Resource | Permission subject | Akses Marketing | Akses Finance | Akses Teknis |
|---|---|---|---|---|
| `MsItemCategory` | `MsItemCategory` | ViewAny, View | - | - |
| `MsItem` | `MsItem` | ViewAny, View | - | - |
| `MsClient` | `MsClient` | Full CRUD (+ kontak & dokumen client) | ViewAny saja (list, bukan detail) | ViewAny, View |
| `MsProjectType` | `MsProjectType` | ViewAny, View | - | ViewAny, View |
| `MsProjectWorkflow` | `MsProjectWorkflow` | ViewAny, View | - | ViewAny, View |
| `MsBankAccount` | `MsBankAccount` | - | ViewAny, View | - |
| `MsCompany` | `MsCompany` | sesuai matriks §6 lanjutan (cek `docs/permision.md`) | | |
| `MsEmployee` | `MsEmployee` | sesuai matriks §6 lanjutan | | |
| `MsUnit` | `MsUnit` | sesuai matriks §6 lanjutan | | |
| `MsStatus` | `MsStatus` | biasanya super_admin only (reference data status) | | |
| `UserProfile` / `User` | `User` | biasanya super_admin only | | |

**Status: ✅ semua 10 resource master selesai & lulus full matrix (60 passed/0 failed).**

1. ✅ `MsUnit`, `MsItemCategory` — tidak bergantung resource lain.
2. ✅ `MsItem` — bergantung `MsItemCategory` dan `MsUnit`.
3. ✅ `MsClient` — dipakai di Quotation nanti.
4. ✅ `MsCompany`, `MsEmployee`, `MsBankAccount` — dipakai di konfigurasi perusahaan/invoice.
5. ✅ `MsProjectType`, `MsProjectWorkflow` — dipakai nanti saat modul Project ada.
6. ✅ `MsStatus` — full CRUD untuk super_admin saja.

**Catatan khusus `MsClient`:** test harus cover juga sub-data kontak & dokumen client (bukan cuma field utama client), karena Marketing dapat full CRUD untuk itu sesuai `docs/permision.md`.

## 3. Resource Transaksi (prioritas kedua)

**Status per 22 November 2026:** baru `TransProjectHd` yang punya spec resource (`resources/trans-project-hd.spec.ts`, lulus di run penuh 22 November). Quotation, Sales Order, Invoice, Payment, dan BAST diuji lewat spec flow (`flows/umum/`, `flows/konsultan/`, `flows/konstruksi/`), termasuk aksi status, guard, dan akses per role; fitur halaman daftar diuji `resources/transaksi-smoke.spec.ts` (lulus 22 November, 2x berturut-turut): akses daftar per role (super_admin, Marketing, Finance, Teknis, PPIC; 200 atau 403 sesuai `RoleSeeder`) untuk Quotation, Sales Order, Invoice, Pembayaran, Project, dan BAST; pencarian nomor dokumen di keenam daftar; filter Status (quotation Draft/Disetujui, invoice Belum Dibayar/Lunas); dan Unduh Excel (.xlsx) di keenam daftar. Spec CRUD per resource seperti master tidak dibuat karena aksi dan guard sudah dicakup spec flow. Matriks lengkap per role (termasuk Admin dan PPIC) ada di `database/seeders/RoleSeeder.php`; tabel di bawah adalah ringkasan untuk menulis test.

| Resource | Slug | Akses Marketing | Akses Finance | Akses Teknis | Akses PPIC |
|---|---|---|---|---|---|
| `TransSalesQuotationHd` | `quotations` | Full: list, lihat, buat, ubah/hapus saat Draft, + Kirim/Setujui/Revisi/Tolak | ViewAny, View saja | Tidak ada akses | Cek `RoleSeeder` |
| `TransSalesOrderHd` | `sales-orders` | ViewAny, View, Update (catatan) | ViewAny, View, Update (catatan) + Buat Invoice (izin terpisah) | ViewAny, View saja | ViewAny, View, Buat Project |
| `TransSalesInvoiceHd` | `invoices` | Tidak ada akses menu | Full: ViewAny, View, Update (sebelum ada pembayaran), Buat Invoice dari SO, Batalkan Invoice | Tidak ada akses | Tidak ada akses |
| `TransSalesPayment` | `payments` | Tidak ada akses menu | Full: ViewAny, View, Create, Konfirmasi, Tolak | Tidak ada akses | Tidak ada akses |
| `TransProjectHd` | `projects` | ViewAny, View | ViewAny, View | ViewAny, View, Ubah Status tahap, Catat Kendala | Full: Buat, Ubah, Sunting Struktur, Ubah Status, Catat dan Selesaikan Kendala |
| `TransBast` | `basts` | ViewAny, View | ViewAny, View | Full: Buat, Ubah, Hapus Draft, Unggah bertanda tangan | ViewAny, View |

Karena akses resource transaksi ini **sangat berbeda per role** (banyak "tidak ada akses menu"), test permission-nya krusial — jangan cuma test "role X bisa akses", tapi juga eksplisit test "role Y TIDAK bisa akses" (403/menu hilang), khususnya:

- Marketing mencoba akses `/dashboard/invoices` langsung via URL → harus ditolak.
- Teknis mencoba akses halaman Invoice/Payment sama sekali → harus ditolak.

### 3.1 Checklist tambahan khusus resource transaksi

Selain checklist generik §1, resource transaksi punya action/tombol custom yang butuh test terpisah (bukan CRUD biasa) — ini overlap dengan `business-flow-strategy.md` tapi perlu di-test juga di level resource/unit untuk memastikan guard-nya benar di luar flow penuh:

| Resource | Tombol/Action custom | Permission | Syarat status |
|---|---|---|---|
| Quotation | Kirim Penawaran | `Send:TransSalesQuotationHd` | Draft |
| Quotation | Setujui Penawaran | `Approve:TransSalesQuotationHd` | Sent |
| Quotation | Revisi | `Revise:TransSalesQuotationHd` | Sent |
| Quotation | Tolak | `Reject:TransSalesQuotationHd` | Sent |
| Sales Order | Buat Invoice | `Create:TransSalesInvoiceHd` | SO Berjalan, ada termin Ready to Bill |
| Sales Order | Buat Project | `Create:TransProjectHd` | SO Berjalan, belum punya project |
| Sales Order | Tutup SO | `Close:TransSalesOrderHd` (super_admin only) | SO Berjalan, tanpa invoice Belum Dibayar |
| Invoice | Batalkan Invoice | `Void:TransSalesInvoiceHd` | Belum Dibayar, tanpa pembayaran Pending/Confirmed |
| Project | Ubah Status tahap | `UpdateStageStatus:TransProjectHd` | Project Berjalan, tahap tidak terkunci |
| Project | Sunting Struktur Tahap | `ManageStages:TransProjectHd` | Project Berjalan, belum ada termin ditagih |
| Project | Catat Kendala | `CreateIssue:TransProjectHd` | Project Berjalan atau Terkendala |
| Project | Selesaikan Kendala | `ResolveIssue:TransProjectHd` | Kendala Terbuka |
| Project | Override | `Override:TransProjectHd` (super_admin only) | Tahap terkunci, project Berjalan |
| BAST | Unggah bertanda tangan | `UploadSigned:TransBast` | Draft |
| Payment | Konfirmasi Pembayaran | `Confirm:TransSalesPayment` | Pending |
| Payment | Tolak Pembayaran | `Reject:TransSalesPayment` | Pending |

Test tiap tombol: (a) tombol tidak muncul kalau status tidak sesuai syarat, (b) tombol tidak muncul kalau role tidak punya permission, (c) klik tombol pada kondisi valid menghasilkan perubahan status yang benar.

## 4. Konvensi Penamaan Test

- File: `resources/<kebab-case-nama-model>.spec.ts`, misal `resources/ms-item.spec.ts`, `resources/trans-project-hd.spec.ts`.
- `test.describe` per resource, nested `test.describe` per role kalau permission test-nya banyak.
- Nama test deskriptif bahasa Indonesia, konsisten dengan spec yang sudah ada di `tests/e2e/`.
