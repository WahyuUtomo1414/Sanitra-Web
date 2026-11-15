# Task 03 — Filament Resource BAST

**Tujuan:** tiga resource: master butir, master template, dan dokumen BAST. Halaman hanya memanggil service dari [02-service-flow.md](02-service-flow.md).

**Acuan:** [filament-resource.md](../../filament-resource.md), [implementation/ui-conventions.md](../../implementation/ui-conventions.md).

**Contoh yang ditiru:**

- Master dengan kode otomatis: `app/Filament/Resources/MsItemCategories/`.
- Master dengan relation manager detail: `app/Filament/Resources/MsClients/` (`ContactsRelationManager`).
- Transaksi dengan aksi kustom dan unduh PDF: `app/Filament/Resources/TransSalesInvoiceHds/` (`ViewTransSalesInvoiceHd`).
- Create yang memanggil service dan `halt()`: `app/Filament/Resources/TransSalesPayments/Pages/CreateTransSalesPayment.php`.

## 1. Generate resource

Migration BAST belum dijalankan, jadi ketiga tabel belum ada di database. `--generate` tidak akan menghasilkan field. Jalankan perintah di bawah; bila gagal karena tabel tidak ada, ulangi **tanpa** `--generate`. Dalam kedua kasus, tulis form, infolist, dan tabel **secara manual** dari daftar kolom di [01-model-migration.md](01-model-migration.md).

```bash
php artisan make:filament-resource MsBastItem --generate --soft-deletes --view --panel=dashboard --no-interaction
php artisan make:filament-resource MsBastTemplate --generate --soft-deletes --view --panel=dashboard --no-interaction
php artisan make:filament-resource TransBastHd --generate --soft-deletes --view --panel=dashboard --no-interaction
```

- [x] Jalankan ketiga perintah (dengan penanganan di atas), lalu isi form, infolist, dan tabelnya manual.
- [x] Rapikan tiap resource: `$navigationGroup = 'Project'`, label Indonesia, ikon, `$recordTitleAttribute`, dan `$slug` berbahasa Inggris seperti resource lain: `bast-items`, `bast-templates`, `basts`.
- [x] Buang dari form dan tabel hasil generate: kolom audit dan field yang diisi sistem.

Label navigasi: `Butir BAST`, `Template BAST`, `BAST`.

## 2. `MsBastItemResource` — Butir BAST

- [x] Form: Kode (`disabled()`, terisi otomatis saat create), Pertanyaan / Pernyataan (wajib, maksimal 255), Keterangan, Boleh Unggah Foto (`Toggle`), Aktif (`Toggle`, bawaan aktif).
- [x] Tabel: kode, pertanyaan, boleh foto (ikon), aktif. Pencarian di kode dan pertanyaan. Filter aktif.
- [x] Export Excel: `ExportAction` di header halaman List, tiru `app/Filament/Resources/MsItemCategories/Pages/ListMsItemCategories.php`.
- [x] Soft delete, restore, dan force delete mengikuti pola master lain yang sudah ada.

## 3. `MsBastTemplateResource` — Template BAST

- [x] Form: Kode (wajib, unik, maksimal 50), Nama Template (wajib, maksimal 128), Tipe Project (`Select` opsional dari tipe project aktif; teks bantuan `'Kosongkan bila berlaku untuk semua tipe project.'`), Judul Dokumen (wajib, maksimal 255), Keterangan, Aktif.
- [x] Tabel: kode, nama, tipe project (tulis `'Semua'` bila kosong), jumlah butir, aktif.
- [x] Relation manager **Butir** (`items`): tabel urut `sequence` berisi urutan, kode butir, pertanyaan, wajib (ikon). Dapat diurutkan ulang dengan `reorderable('sequence')`.
- [x] Form butir di relation manager: `Select` butir (hanya butir aktif yang belum ada di template ini — B-01, B-02), Urutan, Wajib Diisi (`Toggle`, bawaan aktif).
- [x] Validasi unik `(template_id, bast_item_id)` ditampilkan sebagai pesan form `'Butir ini sudah ada di template.'`, bukan error database.

## 4. `TransBastHdResource` — Dokumen BAST

### 4.1 List

- [x] Kolom: nomor BAST, tanggal, project (kode dan nama), client, template, status (badge dari `BastStatus`).
- [x] Filter: status, template, rentang tanggal. Export Excel dengan pola `app/Filament/Resources/TransSalesInvoiceHds/Pages/ListTransSalesInvoiceHds.php`.

### 4.2 Create

- [x] Field Project: `Select` project yang tidak `cancelled`. Label opsi: `kode · nama project`. Bila halaman dibuka dengan `?project=<id>`, project itu terpilih otomatis.
- [x] Field Template: `Select` template aktif yang `project_type_id`-nya kosong atau sama dengan tipe project terpilih (B-03). Pilihan dimuat ulang saat project berganti.
- [x] Field Tanggal (bawaan hari ini, `native(false)`), Pihak yang Menyerahkan (`Select` employee aktif), Nama Penerima, Jabatan Penerima, Catatan.
- [x] Client ditampilkan read-only setelah project dipilih.
- [x] Override `handleRecordCreation()` untuk memanggil `CreateBastService`; tangkap `DomainException`, tampilkan notifikasi bahaya, lalu `$this->halt()`.
- [x] Setelah berhasil, arahkan ke halaman View.

### 4.3 View

- [x] Infolist: nomor, tanggal, project (tautan), client, template, judul dokumen, penyerah, penerima dan jabatan, catatan, status, tautan unduh dokumen bertanda tangan bila ada.
- [x] Aksi header **Download PDF**: memanggil `BastPdfDataService`, mengunduh lewat `response()->streamDownload()`. Tampil saat status Lengkap atau Ditandatangani.
- [x] Aksi header **Unggah Dokumen Bertanda Tangan**: modal dengan `FileUpload` (disk `local`, private, direktori `documents/bast/<id>`, PDF/JPG/PNG, maksimal 10 MB, wajib). Memanggil `UploadSignedBastService`. Tampil saat status Lengkap dan pengguna punya izin `UploadSigned:TransBastHd`.
- [x] Aksi header **Hapus**: memanggil `DeleteBastService`, dengan konfirmasi. Tampil saat status Draft.

### 4.4 Edit

- [x] Hanya tanggal, penyerah, nama dan jabatan penerima, catatan. Disimpan lewat `UpdateBastHeaderService`.
- [x] Bila status Ditandatangani: arahkan ke View dengan notifikasi peringatan.

### 4.5 Relation manager Butir (`items`)

- [x] Tabel urut `sequence`: no, pertanyaan, wajib (ikon), jawaban (badge Ya/Tidak, atau `-`), catatan (dipotong), ada foto (ikon).
- [x] Aksi baris **Isi**: modal berisi teks pertanyaan (read-only), jawaban (`Radio` Ya/Tidak; boleh dikosongkan), catatan, dan foto (`FileUpload` gambar, disk `local`, private, direktori `documents/bast/<id>/items`, maksimal 5 MB) yang hanya tampil bila butir mengizinkan foto. Memanggil `FillBastItemService`.
- [x] Aksi **Isi** tidak tampil saat status Ditandatangani.
- [x] Tanpa aksi buat dan hapus.
- [x] Setelah menyimpan, segarkan halaman agar status dan tombol header mengikuti (pola `refresh-page` yang dipakai relation manager Quotation).

## 5. Tautan dari Project

- [x] `ViewTransProjectHd`: aksi header **Buat BAST** yang mengarah ke halaman Create BAST dengan `?project=<id>`. Tampil bila project tidak `cancelled` dan pengguna punya izin `Create:TransBastHd`.
- [x] `TransProjectHdResource`: relation manager **BAST** (`basts`), read-only: nomor, tanggal, template, status, dengan tautan ke halaman View BAST.

## 6. Dokumentasi

- [x] `docs/filament-resource.md`: tambah tiga resource di §4 (perintah generate), §8, §9, serta bagian form dan tabel.
- [x] `docs/filament-resource.md` §13: tambah baris direktori unggah `documents/bast/...`.

## Verifikasi

- `php artisan route:list --path=dashboard/bast` menampilkan rute ketiga resource.
- `php -l` pada semua file, lalu `vendor/bin/pint --dirty --format agent`.
- Halaman **tidak** dibuka di browser, karena tabelnya belum ada. Sebutkan di laporan bahwa tampilan belum diperiksa.

## Selesai bila

Owner dapat menyiapkan butir dan template, dan Teknis dapat membuat BAST dari project, mengisi butir, mencetak PDF, serta mengunggah dokumen bertanda tangan.

Ketiga resource dibuat dengan generator tanpa introspeksi karena tabel BAST menunggu migration. Dua belas rute terverifikasi setelah melewati cache rute lama untuk proses verifikasi. Browser belum diperiksa.
