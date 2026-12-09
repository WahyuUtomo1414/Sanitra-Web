# Requirement Filament Resource Sanitra

> **Arsip, bukan acuan.** Digantikan [filament.md](../teknis/filament.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status:** Implemented (master dan transaksi). Semua migration sudah dijalankan · **Acuan:** [database.md](database.md), [srs.md](../srs.md) · **Panel:** Filament 5.9.0

> **Catatan keterbaruan (21 November 2026).** Standar umum di dokumen ini (§5–§13: struktur resource, label Indonesia, slug, kolom audit, upload) masih berlaku. Yang **sudah tidak sesuai kode**:
> - Nama model transaksi di §2, §14–§17 memakai nama lama `TransQuotationHd`, `TransProjectHd` (pilih quotation), `TransInvoiceHd`, `TransPayment`. Nama yang dipakai kode: `TransSalesQuotationHd`, `TransSalesOrderHd`, `TransSalesTerm`, `TransSalesInvoiceHd`, `TransSalesPayment`. Sales Order adalah perantara: project dibuat dari Sales Order, bukan dari quotation.
> - Field `status_id` dan nominal tidak diisi dari form; keduanya di-set service.
> - Daftar resource belum memuat Sales Order dan BAST.
>
> Untuk resource transaksi, rujuk dulu [implementation/](implementation/full-flow.md), [task/konsultan/03-filament-resource.md](../task/konsultan/03-filament-resource.md), dan [task/bast/README.md](../task/bast/README.md).

## 1. Tujuan

Dokumen ini menjadi acuan pembuatan resource admin menggunakan Filament untuk aplikasi internal Sanitra.

Scope tahap ini:

- Generate resource memakai command artisan.
- Fokus pada resource, form, table, infolist, dan relation manager.
- Resource disesuaikan dengan struktur database pada `docs/database.md`.
- Resource memakai model domain dengan `SoftDeletes`, `AuditedBySoftDelete`, dan `protected $guarded = ['id'];`.
- Role dan permission admin memakai Spatie Permission.
- Semua label UI wajib memakai bahasa Indonesia.

Catatan penting:

- Panel admin memakai model `User` bawaan Laravel (tabel `users`), bukan tabel `admin`.
- Nama tabel domain mengikuti ERD (`ms_*`, `trans_*`) dan model mengikuti pemetaan Laravel (`MsCompany`, `TransQuotationHd`, dst.) — lihat `database.md` §2.
- Nama **resource class dan folder** ikut nama model (`MsCompanyResource`, `TransQuotationHdResource`). Prefix `Ms`/`Trans` **tidak boleh bocor ke UI**: setiap resource wajib override `$navigationLabel`, `$modelLabel`, `$pluralModelLabel`, dan `$slug` ke bahasa Indonesia bersih (lihat §6 dan §9).
- Trait `AuditedBySoftDelete` di proyek ini **melempar `RuntimeException`** jika tidak ada user login. Seeder dan console command wajib memanggil `Auth::setUser($user)` sebelum menyimpan model domain.

## 2. Model Resource

Resource standalone (15):

- `User`
- `MsCompany`
- `MsEmployee`
- `MsClient`
- `MsProjectType`
- `MsProjectWorkflow`
- `MsItemCategory`
- `MsItem`
- `MsUnit`
- `MsBankAccount`
- `MsStatus`
- `TransQuotationHd`
- `TransProjectHd`
- `TransInvoiceHd`
- `TransPayment`

Model yang **tidak** jadi resource standalone (dikelola lewat relation manager):

| Model | Dikelola dari resource |
| --- | --- |
| `MsItemUnit` | `MsItemResource` |
| `MsClientContact` | `MsClientResource` |
| `MsDocument` | `MsClientResource` untuk saat ini; tabel dokumen dirancang bersama untuk entitas lain |
| `TransQuotationDt` | `TransQuotationHdResource` |
| `TransQuotationTerm` | `TransQuotationHdResource` |
| `TransProjectDt` | `TransProjectHdResource` |
| `TransProjectMonitoring` | `TransProjectHdResource` (read-only, append-only log) |
| `TransInvoiceDt` | `TransInvoiceHdResource` |

Resource infrastruktur (read-only, hanya View dan List):

| Model | Keterangan |
| --- | --- |
| `ActivityLog` | Log aktivitas user dari paket `spatie/laravel-activitylog`. |
| `ErrorLog` | Log exception aplikasi dari tabel `sys_error_log`. |

Catatan:

- Semua resource domain memakai pola soft delete dan audit user.
- Model domain wajib menulis `protected $table` eksplisit karena nama tabel mengikuti ERD.
- Model domain memakai `protected $guarded = ['id'];`, bukan `$fillable`; `MsDocument` juga menjaga `ref_type` dan `ref_id` dari mass assignment.
- Resource infrastruktur meng-override `canCreate()`, `canEdit()`, dan `canDelete()` agar selalu return `false` — tidak ada action tulis sama sekali.

## 3. Dependency

Package yang dibutuhkan:

```bash
composer require filament/filament
composer require spatie/laravel-permission
```

Setelah dependency terpasang:

- Buat panel admin Filament.
- Publish migration dan config Spatie Permission sesuai dokumentasi package.
- Tambahkan trait `HasRoles` pada model `User`.
- Jangan menambah kolom `level`, `role`, atau `permission` pada tabel `users`.

## 4. Command Generate Resource

Command resource mengikuti preferensi:

- Pakai `php artisan make:filament-resource`.
- Pakai `--generate` untuk introspect model.
- Pakai `--soft-deletes` untuk resource domain yang memakai soft delete.

Daftar command:

```bash
php artisan make:filament-resource User --generate
php artisan make:filament-resource MsCompany --generate --soft-deletes
php artisan make:filament-resource MsEmployee --generate --soft-deletes
php artisan make:filament-resource MsClient --generate --soft-deletes
php artisan make:filament-resource MsProjectType --generate --soft-deletes
php artisan make:filament-resource MsProjectWorkflow --generate --soft-deletes
php artisan make:filament-resource MsItemCategory --generate --soft-deletes
php artisan make:filament-resource MsItem --generate --soft-deletes
php artisan make:filament-resource MsUnit --generate --soft-deletes
php artisan make:filament-resource MsBankAccount --generate --soft-deletes
php artisan make:filament-resource MsStatus --generate --soft-deletes
php artisan make:filament-resource TransQuotationHd --generate --soft-deletes
php artisan make:filament-resource TransProjectHd --generate --soft-deletes --view --panel=dashboard --no-interaction
php artisan make:filament-resource TransInvoiceHd --generate --soft-deletes
php artisan make:filament-resource TransPayment --generate --soft-deletes
php artisan make:filament-resource TransBast --soft-deletes --view --panel=dashboard --no-interaction
```

Catatan:

- `UserResource` tidak memakai `--soft-deletes` karena tabel `users` bawaan Laravel belum memakai soft delete.
- Resource domain memakai `--soft-deletes` karena tabel domain memakai `$this->addAuditColumns($table);`.
- Folder resource yang dihasilkan tetap memakai prefix (`App\Filament\Resources\MsCompany\...`). **Tidak** di-rename manual — folder dengan prefix diterima apa adanya, hanya UI yang dibersihkan.

## 5. Standar Struktur Resource

Resource dirapikan dengan pola modular:

```php
<?php

namespace App\Filament\Resources\MsCompany;

use App\Filament\Resources\MsCompany\Pages\CreateMsCompany;
use App\Filament\Resources\MsCompany\Pages\EditMsCompany;
use App\Filament\Resources\MsCompany\Pages\ListMsCompanies;
use App\Filament\Resources\MsCompany\Pages\ViewMsCompany;
use App\Filament\Resources\MsCompany\Schemas\MsCompanyForm;
use App\Filament\Resources\MsCompany\Schemas\MsCompanyInfolist;
use App\Filament\Resources\MsCompany\Tables\MsCompaniesTable;
use App\Models\MsCompany;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MsCompanyResource extends Resource
{
    protected static ?string $model = MsCompany::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|UnitEnum|null $navigationGroup = 'Perusahaan';

    protected static ?string $navigationLabel = 'Perusahaan';

    protected static ?string $modelLabel = 'Perusahaan';

    protected static ?string $pluralModelLabel = 'Perusahaan';

    protected static ?string $slug = 'companies';

    public static function form(Schema $schema): Schema
    {
        return MsCompanyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsCompanyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsCompaniesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMsCompanies::route('/'),
            'create' => CreateMsCompany::route('/create'),
            'view' => ViewMsCompany::route('/{record}'),
            'edit' => EditMsCompany::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
```

## 6. Properti Resource

**WAJIB** override empat properti berikut di setiap resource — jangan andalkan auto-derive dari class name, karena akan menghasilkan label jelek seperti "Ms Companies" atau "Trans Quotation Hds":

```php
protected static ?string $model = ModelName::class;

protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

protected static string|UnitEnum|null $navigationGroup = 'Nama Group';

protected static ?string $navigationLabel = 'Label Bahasa Indonesia';

protected static ?string $modelLabel = 'Label Bahasa Indonesia';

protected static ?string $pluralModelLabel = 'Label Bahasa Indonesia';

protected static ?string $slug = 'url-slug-bersih';
```

Ketentuan:

- Label wajib bahasa Indonesia tanpa prefix `Ms`/`Trans`.
- `$slug` wajib di-set agar URL bersih (misal `/admin/companies`, bukan `/admin/ms-companies`).
- Nama model tetap PascalCase (`MsCompany`, `TransQuotationHd`).
- Nama tabel tetap mengikuti `docs/database.md` (`ms_company`, `trans_quotation_hd`).

## 7. Standar Page

Page default untuk resource domain:

- `List`
- `Create`
- `View`
- `Edit`

Pengecualian:

- `UserResource` memakai `List`, `Create`, dan `Edit` (tanpa `View` karena data user sederhana).
- Halaman detail memakai `Infolist`.
- Resource header transaksi (`TransQuotationHd`, `TransProjectHd`, `TransInvoiceHd`) wajib punya halaman `View` dengan relation manager detail.
- Form resource wajib memakai `Filament\Schemas\Components\Section` dan setiap section memakai `columnSpanFull()` agar input dikelompokkan per konteks (misal `Informasi Utama`, `Relasi`, `Nominal`, `Status`). Isi section mengikuti layout dua kolom di §7.1.
- Infolist resource wajib memakai `Filament\Schemas\Components\Section` dengan minimal section `Informasi Utama` dan `Audit Data`; setiap section memakai `columnSpanFull()` dan isi section mengikuti layout dua kolom di §7.1.
- Section `Audit Data` berisi `createdBy`, `created_at`, `updatedBy`, `updated_at`, `deletedBy`, dan `deleted_at` untuk resource domain yang memakai audit/soft delete.

### 7.1 Standar Layout Form dan Halaman Detail

Aturan ini berlaku untuk **semua resource**, baik form Create/Edit maupun infolist halaman View. `columnSpanFull()` pada `Section` mengatur lebar section terhadap halaman; `->columns(2)` pada section mengatur field **di dalamnya**. Keduanya harus dipakai bersama. Filament menampilkan dua kolom mulai breakpoint `lg` dan satu kolom pada layar yang lebih kecil.

- Setiap section yang berisi field memakai `->columnSpanFull()->columns(2)`. Ini mencakup `Informasi Utama`, `Relasi`, `Status`, `Audit Data`, dan section lain yang relevan.
- Field pendek memakai lebar **satu kolom** agar dua field yang berkaitan tampil berdampingan. Pasangkan secara logis dan jaga urutan yang sama di form serta infolist: misalnya **Nama | Nama Legal**, **Email | Telepon**, **Dibuat Oleh | Dibuat Pada**, dan seterusnya.
- `Deskripsi` memakai `->columnSpanFull()`. Field teks panjang atau multiline lain, seperti alamat dan catatan, juga boleh selebar dua kolom agar mudah dibaca atau diisi.
- Jangan memakai `->columnSpanFull()` pada semua input atau entry. Jika satu section memiliki jumlah field pendek ganjil, field terakhir boleh menempati satu kolom; jangan dipasangkan dengan field yang tidak berkaitan hanya untuk mengisi baris.
- Pilihan relasi (`Select` pada form, nama relasi pada infolist) mengikuti grid yang sama. Bila ada dua relasi terkait, letakkan berdampingan di section `Relasi`.
- Field audit di halaman View ditata berpasangan per kejadian: `createdBy` dengan `created_at`, `updatedBy` dengan `updated_at`, dan `deletedBy` dengan `deleted_at` jika record dihapus.

Contoh pola `MsCompanyForm` (aturan yang sama diterapkan pada resource lain):

```php
Section::make('Informasi Utama')
    ->columnSpanFull()
    ->columns(2)
    ->schema([
        TextInput::make('name')->label('Nama'),
        TextInput::make('legal_name')->label('Nama Legal'),
        TextInput::make('email')->label('Email'),
        TextInput::make('phone')->label('Telepon'),
        Textarea::make('address')->label('Alamat')->columnSpanFull(),
        TextInput::make('postal_code')->label('Kode Pos'),
        Textarea::make('description')->label('Deskripsi')->columnSpanFull(),
    ]),

Section::make('Relasi')
    ->columnSpanFull()
    ->columns(2)
    ->schema([
        Select::make('pic_employee_id')->label('PIC Karyawan'),
    ]),
```

Contoh pola `MsCompanyInfolist`:

```php
Section::make('Informasi Utama')
    ->columnSpanFull()
    ->columns(2)
    ->schema([
        TextEntry::make('name')->label('Nama'),
        TextEntry::make('legal_name')->label('Nama Legal'),
        TextEntry::make('email')->label('Email'),
        TextEntry::make('phone')->label('Telepon'),
        TextEntry::make('address')->label('Alamat')->columnSpanFull(),
        TextEntry::make('postal_code')->label('Kode Pos'),
        TextEntry::make('description')->label('Deskripsi')->columnSpanFull(),
    ]),

Section::make('Relasi')
    ->columnSpanFull()
    ->columns(2)
    ->schema([
        TextEntry::make('parent.name')->label('Perusahaan Induk'),
        TextEntry::make('picEmployee.name')->label('PIC Karyawan'),
    ]),
```

Field lain seperti kode, status aktif, gambar, dan field khusus resource tetap ditampilkan dalam section yang sesuai; atur urutannya agar pasangan utama di atas tidak terpecah.

### 7.2 Standar Pesan Validasi Form (Belum Diimplementasikan)

Standar ini berlaku untuk semua form Create/Edit resource, form relation manager, dan form pengguna. Tujuannya agar user tahu field yang bermasalah dan cara memperbaikinya.

- Tampilkan pesan kesalahan di dekat field yang gagal validasi, memakai bahasa Indonesia yang singkat dan spesifik. Nama field dalam pesan harus sama dengan label yang terlihat di form, bukan nama kolom database seperti `company_id`.
- Terjemahkan aturan umum secara terpusat, misalnya wajib diisi, format email, pilihan tidak valid, nilai minimum/maksimum, batas panjang, dan file unggahan. Jangan menulis ulang pesan umum di setiap input.
- Tambahkan pesan khusus hanya untuk aturan yang membutuhkan konteks bisnis, misalnya kode sudah digunakan, total bobot workflow harus 100%, unit dasar item harus tepat satu, atau termin belum memenuhi syarat penagihan.
- Jangan menampilkan nama tabel, nama rule, stack trace, atau pesan database mentah kepada user. Pesan harus menyebut tindakan yang bisa dilakukan.
- Pertahankan validasi sisi server. Tanda wajib, helper text, dan pembatasan pilihan di UI membantu pengisian, tetapi tidak menggantikan pesan saat penyimpanan gagal.
- Pastikan locale aplikasi dan berkas terjemahan validasi bahasa Indonesia tersedia pada setiap environment. Periksa pesan untuk form utama dan relation manager, termasuk kondisi create dan edit.

Contoh pesan: **“Nama perusahaan wajib diisi.”**, **“Masukkan alamat email yang valid.”**, dan **“Kode klien sudah digunakan.”**

## 8. Navigation Group

Diperbarui 22 November 2026. Prinsip: **transaksi harian di atas, data referensi di bawah**. Urutan grup dikunci di `DashboardPanelProvider::panel()` lewat `->navigationGroups([...])`; urutan menu di dalam grup lewat `$navigationSort` tiap resource. Grup Master Data dan Sistem dilipat secara bawaan agar sidebar pendek. Tiap role tetap hanya melihat menu yang diizinkan.

| Urutan grup | Group | Menu (urut `$navigationSort`) | Dilipat |
| --- | --- | --- | --- |
| 1 | `Penjualan` | Quotation (1), Sales Order (2) | – |
| 2 | `Project` | Project (1), BAST (2); Support Service menyusul di sini | – |
| 3 | `Keuangan` | Invoice (1), Pembayaran (2) | – |
| 4 | `Master Data` | Klien (1), Perusahaan (2), Karyawan (3), Rekening Bank (4), Item (5), Kategori Item (6), Unit (7), Tipe Project (8), Import Master Data (99). Tahap pekerjaan (`MsProjectWorkflow`) tidak punya menu; dikelola di tab Tahap Pekerjaan halaman Tipe Project | ✓ |
| 5 | `Pengguna` | Pengguna (1), Role & Izin (2, resource Filament Shield; diatur lewat `FilamentShieldPlugin::make()->navigationGroup()` di panel provider), Profil Saya (99) | – |
| 6 | `Sistem` | Status (1), Activity Log (2), Log Error (3) | ✓ |

Resource baru wajib memakai salah satu nama grup di atas (string harus sama persis) dan mengisi `$navigationSort`. Grup baru ditambahkan ke `navigationGroups()` di posisi yang sesuai. Grup yang tidak terdaftar di `navigationGroups()` tampil paling atas; ini juga berlaku untuk resource bawaan plugin, jadi atur grupnya lewat API plugin.

## 9. Label, Slug, dan Icon Resource

| Model | Navigation Label | Model Label | Plural Model Label | Slug | Group | Icon |
| --- | --- | --- | --- | --- | --- | --- |
| `ActivityLog` | `Activity Log` | `Activity Log` | `Activity Log` | `activity-logs` | `Sistem` | `heroicon-o-clipboard-document-list` |
| `ErrorLog` | `Log Error` | `Log Error` | `Log Error` | `error-logs` | `Sistem` | `heroicon-o-bug-ant` |
| `User` | `Pengguna` | `Pengguna` | `Pengguna` | `users` | `Pengguna` | `heroicon-o-users` |
| `MsCompany` | `Perusahaan` | `Perusahaan` | `Perusahaan` | `companies` | `Perusahaan` | `heroicon-o-building-office-2` |
| `MsEmployee` | `Karyawan` | `Karyawan` | `Karyawan` | `employees` | `Perusahaan` | `heroicon-o-identification` |
| `MsClient` | `Klien` | `Klien` | `Klien` | `clients` | `Perusahaan` | `heroicon-o-user-circle` |
| `MsBankAccount` | `Rekening Bank` | `Rekening Bank` | `Rekening Bank` | `bank-accounts` | `Perusahaan` | `heroicon-o-building-library` |
| `MsItemCategory` | `Kategori Item` | `Kategori Item` | `Kategori Item` | `item-categories` | `Item` | `heroicon-o-tag` |
| `MsItem` | `Item` | `Item` | `Item` | `items` | `Item` | `heroicon-o-cube` |
| `MsUnit` | `Unit` | `Unit` | `Unit` | `units` | `Item` | `heroicon-o-scale` |
| `MsProjectType` | `Tipe Project` | `Tipe Project` | `Tipe Project` | `project-types` | `Project` | `heroicon-o-squares-2x2` |
| `MsStatus` | `Status` | `Status` | `Status` | `statuses` | `Master Data` | `heroicon-o-check-badge` |
| `TransQuotationHd` | `Quotation` | `Quotation` | `Quotation` | `quotations` | `Penjualan` | `heroicon-o-document-text` |
| `TransProjectHd` | `Project` | `Project` | `Project` | `projects` | `Project` | `heroicon-o-briefcase` |
| `TransBast` | `BAST` | `BAST` | `BAST` | `basts` | `Project` | `heroicon-o-document-check` |
| `TransInvoiceHd` | `Invoice` | `Invoice` | `Invoice` | `invoices` | `Keuangan` | `heroicon-o-document-currency-dollar` |
| `TransPayment` | `Pembayaran` | `Pembayaran` | `Pembayaran` | `payments` | `Keuangan` | `heroicon-o-banknotes` |

## 10. Standar Implementasi

Setelah command resource dijalankan:

- Rapikan resource class agar sesuai pola modular Filament (§5).
- Sesuaikan `navigationGroup`, `navigationIcon`, `navigationLabel`, `modelLabel`, `pluralModelLabel`, dan `slug`.
- Rapikan form schema (bagi per `Section` dengan `columnSpanFull()` dan `columns(2)` untuk isinya; lihat §7.1).
- Rapikan table schema.
- Tambahkan infolist untuk halaman detail dengan aturan dua kolom yang sama (§7.1).
- Tambahkan kolom audit `createdBy`, `updatedBy`, dan `deletedBy` pada semua table resource domain.
- Aktifkan query tanpa `SoftDeletingScope` untuk resource domain.
- Pertahankan dukungan soft delete pada table action dan filter.
- Pastikan form tidak menginput manual `created_by`, `updated_by`, dan `deleted_by`.

Catatan:

- Audit user otomatis diisi oleh trait `AuditedBySoftDelete`.
- Kolom `active` boleh tampil di form sebagai toggle.
- Kolom `deleted_by` hanya relevan untuk data yang sudah soft delete.
- Field upload menyimpan path file sesuai rancangan database.
- Kolom nominal Rupiah (`decimal(20, 6)`) di form memakai `TextInput::numeric()` dengan prefix "Rp" dan di table memakai `TextColumn::money('IDR')`.

## 11. Kolom Audit Table

Semua table resource domain wajib menambahkan kolom:

```php
TextColumn::make('createdBy.name')
    ->label('Dibuat Oleh')
    ->badge()
    ->description(fn ($record) => $record->created_at?->format('d M Y H:i'))
    ->sortable(),

TextColumn::make('updatedBy.name')
    ->label('Diubah Oleh')
    ->badge()
    ->description(fn ($record) => $record->updated_at?->format('d M Y H:i'))
    ->sortable()
    ->toggleable(isToggledHiddenByDefault: true),

TextColumn::make('deletedBy.name')
    ->label('Dihapus Oleh')
    ->badge()
    ->description(fn ($record) => $record->deleted_at?->format('d M Y H:i'))
    ->sortable()
    ->toggleable(isToggledHiddenByDefault: true),
```

Ketentuan:

- `Dibuat Oleh` tampil default di table.
- `Diubah Oleh` dan `Dihapus Oleh` dibuat toggleable agar table tetap ringkas.
- Relasi audit berasal dari trait `AuditedBySoftDelete` (`createdBy`, `updatedBy`, `deletedBy`).

## 12. Action dan Filter Table

Action resource domain:

- `ViewAction`
- `EditAction`
- `DeleteAction`
- `RestoreAction`
- `ForceDeleteAction`

Bulk action resource domain:

- `DeleteBulkAction`
- `RestoreBulkAction`
- `ForceDeleteBulkAction`

Filter umum:

- Filter `active` untuk semua resource master.
- Filter trashed/soft delete untuk resource domain.
- Filter tanggal transaksi untuk resource transaksi.

Filter khusus:

- Filter `company_id` untuk `MsEmployee`, `MsProjectType`, dan resource transaksi.
- Filter tipe project pada resource transaksi memakai foreign key masing-masing.
- Filter `item_category_id` dan `project_category` (Alur Kerja) untuk `MsItem`.
- Filter `type` untuk `MsStatus` (quotation, project, project_dt, term, invoice, payment).
- Filter `client_id` untuk `TransQuotationHd`, `TransProjectHd`, dan `TransInvoiceHd`.
- Filter `status_id` untuk semua resource transaksi (query status dibatasi per `type` entitas).
- Filter `due_date` untuk `TransInvoiceHd`.
- Filter `payment_method` dan `status_id` untuk `TransPayment`.

Catatan:

- `ForceDeleteAction` dibatasi untuk role super admin.
- `UserResource` tidak perlu action soft delete selama tabel `users` belum memakai soft delete.
- Resource transaksi punya **custom action** untuk transisi status (lihat §14 bagian resource terkait).

## 13. Standar Upload File

Field upload wajib memakai `FileUpload`.

Contoh konfigurasi:

```php
FileUpload::make('image')
    ->label('Gambar')
    ->image()
    ->disk('public')
    ->directory('items')
    ->visibility('public')
    ->preserveFilenames()
    ->maxSize(2048);
```

Ketentuan:

- Gunakan `disk('public')` untuk upload yang memang boleh diakses publik. Dokumen klien memakai `disk('local')` dengan visibilitas private.
- Gunakan `directory()` sesuai nama tabel atau konteks resource.
- Database hanya menyimpan path file, bukan binary file.
- Jalankan `php artisan storage:link` agar file di disk public bisa diakses dari browser; dokumen private tidak memakai storage link publik.

Mapping directory upload:

| Resource | Field | Disk | Directory |
| --- | --- | --- | --- |
| `UserResource` | `avatar` | `public` | `users/avatar` |
| `MsItemResource` | `image` | `public` | `items` |
| `MsClientResource` → `DocumentsRelationManager` | `file_path` | `local` (private) | `documents/client/{client_id}` |
| `TransPaymentResource` | `payment_proof` | `public` | `payments/proof` |
| `TransBastResource` | `signed_file_path` | `local` (private) | `documents/bast/{bast_id}` |

## 14. Form Per Resource

### 14.1 User

Field:

- `name`
- `email`
- `password`
- `employee_id`
- `avatar`
- role Spatie Permission

Catatan:

- `employee_id` memakai select relasi ke `MsEmployee`; unique karena satu employee maksimal satu user.
- `password` wajib saat create, opsional saat edit.
- `avatar` memakai `FileUpload`, opsional.
- Role user dikelola melalui Spatie Permission.

### 14.2 MsCompany

Field:

- `code`
- `name`
- `legal_name`
- `email`
- `phone`
- `address`
- `postal_code`
- `logo`
- `description`
- `pic_employee_id`
- `active`

Catatan:

- `parent_id` tidak tampil di form; company baru otomatis berinduk ke ID 1. Company ID 1 adalah induk permanen tanpa parent.
- `pic_employee_id` hanya tampil saat edit, berisi karyawan dari company tersebut dan divalidasi saat penyimpanan.
- `address` dan `postal_code` wajib pada input baru. `logo` adalah upload gambar pada disk `public`, tidak termasuk import Excel. URL disk `public` memakai path `/storage` agar pratinjau FileUpload memuat dari host halaman yang sedang dibuka.
- Company ID 1 wajib aktif dan tidak dapat dihapus.
- `description` memakai textarea.
- `active` memakai toggle.

### 14.3 MsEmployee

Field:

- `code`
- `name`
- `position`
- `company_id`
- `email`
- `phone`
- `active`

Catatan:

- `company_id` memakai select relasi ke `MsCompany`, wajib.
- `position` memakai select enum `EmployeePosition`: Owner, Marketing, Teknis, Finance. Nilai lama `Operasional` dan `Penjualan` ditampilkan sebagai Teknis dan Marketing saat form diedit; penyimpanan memperbarui nilainya.
- Halaman view/edit memiliki relation manager Dokumen Karyawan yang memakai `ms_document`, mengisi referensi otomatis, menyimpan PDF/gambar secara private, serta menyediakan preview dan unduh.

### 14.4 MsClient

Field:

- `code`
- `name`
- `pic_employee_id`
- `email`
- `phone`
- `address`
- `description`
- `active`

Catatan:

- `code` wajib unik (FR-03).
- `pic_employee_id` memakai select relasi ke `MsEmployee`, opsional; label UI **PIC Internal**.
- `email` dan `phone` tetap berada di tabel client sebagai **Email Umum** dan **Telepon Umum**. Kontak orang dikelola lewat relation manager.
- `address` memakai textarea.
- Dokumen dan kontak dikelola setelah client tersimpan melalui relation manager pada halaman Edit; halaman View menampilkan keduanya tanpa action perubahan.

### 14.5 MsProjectType

Field:

- `code`
- `name`
- `category` (label **Alur Kerja**)
- `company_id`
- `active`

Catatan:

- `company_id` memakai select relasi ke `MsCompany`, opsional.
- `category` memakai select enum `ProjectCategory` (Konsultan, Konstruksi, Support Service), wajib. Field dinonaktifkan setelah tipe dipakai quotation atau project (`MsProjectType::isCategoryLocked()`); hook `updating` di model menolak perubahan dan halaman Edit menampilkannya sebagai notifikasi.
- Layar lain menampilkan tipe lewat `display_name`: nama saja, atau `"{nama} ({alur kerja})"` bila berbeda.

Relation manager:

- `WorkflowsRelationManager` (tab **Tahap Pekerjaan**, datar) → mengelola `MsProjectWorkflow` tipe Konsultan dari halaman Lihat dan Ubah Tipe Project. Disembunyikan untuk Support Service (tanpa tahap) dan Konstruksi.
- `ConstructionWorkflowsRelationManager` (tab **Tahap Pekerjaan**, bertingkat) → tipe Konstruksi: tahap (No 1) dan sub-pekerjaan (No 1.1). Bobot hanya di tahap, sub mendapat bobot tahap ÷ jumlah sub. Aksi Tambah Tahap (header), **Sub** (baris tahap), Lihat (Grid 2), Ubah, Hapus (tahap ikut menghapus sub). Seret: tahap membawa sub-nya, sub hanya di dalam tahapnya. Filter **Sembunyikan sub-pekerjaan**. Rangkuman: jumlah tahap dan sub, total bobot, aktif.

### 14.6 MsProjectWorkflow (relation manager Tahap Pekerjaan)

Tidak punya resource dan menu sendiri sejak 29 November 2026.

Field modal Tambah/Ubah (dua kolom):

- `name`
- `sequence`: bawaan nomor berikutnya; unik per tipe (`type_id`, `sequence`).
- `progress_weight`: 0–100; helper text menampilkan total bobot tahap lain.
- `active`
- `description`
- `work_detail`: `PointListRepeater` (array JSON poin pekerjaan).

Catatan:

- `type_id` terisi otomatis dari Tipe Project pemilik.
- Urutan bisa diseret (`reorderable('sequence')`). `reorderTable` di-override: semua tahap dipindah ke angka sementara dulu, lalu diberi 1..n, karena unique `(type_id, sequence)`.
- Hapus = soft delete. Urutan tahap terhapus dipindah ke `1.000.000 + id` agar nomornya bisa dipakai lagi, lalu tahap lain dinomori ulang.
- Validasi aplikasi: total `progress_weight` per `type_id` harus 100 sebelum workflow dipakai di project (BR-03).

### 14.7 MsItemCategory

Field:

- `code`
- `name`
- `description`
- `active`

### 14.8 MsItem

Field:

- `item_category_id`
- `project_category` (label **Alur Kerja**)
- `code`
- `name`
- `image`
- `description`
- `active`

Relation manager:

- `UnitsRelationManager` → mengelola `MsItemUnit` dari halaman detail Item.

Catatan:

- `item_category_id` memakai select relasi ke `MsItemCategory`, wajib.
- `project_category` memakai select enum `ProjectCategory`, opsional. Kosong = item muncul di quotation semua alur kerja; terisi = hanya di quotation dengan alur kerja tipe project yang sama (`MsItem::scopeUsableFor`).
- `image` memakai `FileUpload` disk `public` directory `items`, opsional.
- Unit pertama yang ditambahkan dari relation manager otomatis menjadi unit dasar. Unit berikutnya bukan unit dasar; unit dasar tidak bisa diganti atau dihapus dari UI.

### 14.9 MsUnit

Field:

- `code`
- `name`
- `type`
- `description`
- `active`

`type` dipilih dari dua opsi: **Waktu** (nilai tersimpan `waktu`) dan **Barang** (nilai tersimpan `barang`). Tabel dan halaman detail menampilkan label bahasa Indonesia.

### 14.10 MsBankAccount

Field:

- `code`
- `name`
- `bank_name`
- `account_number`
- `account_name`
- `description`
- `active`

Catatan:

- `account_number` disimpan sebagai string agar nol awal tidak hilang.
- Field `name` berlabel **Label Rekening** pada form, tabel daftar, dan halaman detail; `bank_name` tetap Nama Bank.

### 14.11 MsStatus

Field:

- `type`
- `code`
- `name`
- `description`
- `active`

Catatan:

- `type` memakai select dengan opsi fixed: `quotation`, `project`, `project_dt`, `term`, `invoice`, `payment`. Idealnya pakai PHP Enum.
- Kombinasi (`type`, `code`) wajib unik.
- Data awal 25 status disiapkan via seeder sesuai SRS §6.1.

### 14.12 TransQuotationHd

Field:

- `code`
- `transaction_date`
- `client_id`
- `project_type_id`
- `company_id`
- `payment_type`
- `vat_type`
- `vat_amount`
- `discount_total`
- `subtotal`
- `grand_total`
- `notes`
- `status_id`

Relation manager:

- `ItemsRelationManager` → mengelola `TransQuotationDt`.
- `TermsRelationManager` → mengelola `TransQuotationTerm`.

Custom action (menggantikan edit status langsung):

- `SendAction` → ubah status dari Draft ke Sent.
- `ApproveAction` → ubah status dari Sent ke Approved; project kemudian dibuat lewat form create Project dengan memilih quotation Approved.
- `RejectAction` → ubah status dari Sent ke Rejected.

Catatan:

- `client_id`, `project_type_id`, `company_id` wajib.
- `status_id` select dibatasi `MsStatus::where('type', 'quotation')`.
- `subtotal`, `vat_amount`, `discount_total`, `grand_total` dihitung dari detail; input manual dinonaktifkan atau read-only di form.
- Setelah status Approved/Rejected, form tidak bisa diedit.
- Tombol Kirim Penawaran dan Download PDF pada Draft hanya tampil jika quotation memiliki minimal satu item, total `percentage` termin 100%, dan threshold antartermin unik (syarat DP dihapus 15 November 2026). Halaman View menampilkan syarat pertama yang belum terpenuhi. Service tetap memvalidasi ulang sebelum mengirim atau menyiapkan PDF.

### 14.13 TransProjectHd

Form create memilih Sales Order Berjalan yang belum memiliki Project. Client, company, dan tipe project tampil sebagai informasi dari Sales Order. Field yang diisi pengguna adalah PIC aktif dari company penerbit, nama Project, tanggal mulai dan selesai, dan catatan. Form edit menyediakan field yang sama tanpa opsi mengganti Sales Order. Nomor, progress, dan status tampil di detail.

Relation manager: Tahap (status, override, dan struktur sekaligus), Kendala (buat, lihat, dan selesaikan), serta Log Monitoring (baca saja).

### 14.14 TransInvoiceHd

Field:

- `code`
- `transaction_date`
- `project_hd_id`
- `quotation_hd_id`
- `client_id`
- `company_id`
- `bank_account_id`
- `due_date`
- `subtotal`
- `vat_type`
- `vat_amount`
- `grand_total`
- `notes`
- `status_id`

Relation manager:

- `TermsRelationManager` → mengelola `TransInvoiceDt`.
- `PaymentsRelationManager` → menampilkan `TransPayment` terkait invoice.

Custom action:

- `VoidAction` → ubah status jadi Void, kembalikan termin ke Ready to Bill.
- `PrintPdfAction` → cetak invoice.

Catatan:

- `status_id` select dibatasi `MsStatus::where('type', 'invoice')`.
- Pembuatan invoice sekaligus ubah termin jadi Invoiced dan kunci tahap Completed; wajib transaksi database (NFR-04).
- Invoice tidak bisa diedit setelah ada pembayaran (BR-11).

### 14.15 TransPayment

Field:

- `code`
- `transaction_date`
- `invoice_hd_id`
- `amount`
- `payment_method`
- `reference_no`
- `payment_proof`
- `notes`
- `status_id`

Catatan:

- `invoice_hd_id` memakai select relasi ke `TransInvoiceHd`, wajib.
- `payment_proof` memakai `FileUpload` disk `public` directory `payments/proof`, opsional.
- `reference_no` opsional (tidak semua metode punya referensi, misal cash).
- `status_id` select dibatasi `MsStatus::where('type', 'payment')`.
- Hanya payment berstatus Confirmed yang dihitung ke pelunasan invoice.

### 14.16 BAST

- Satu form tanpa daftar butir; rincian dan alurnya ada di [task/bast/README.md](../task/bast/README.md).
- Dokumen BAST memilih project saat dibuat. Klien berasal dari project dan tidak dapat diisi manual.
- **Tahap Project** opsional; bila dipilih, nama pekerjaan dan periode mengikuti tahap, bila kosong mengikuti project. Nama pekerjaan tetap dapat diubah.
- Isian: tanggal, tempat (bawaan Tangerang Selatan), nama pekerjaan, periode mulai dan selesai, laporan pekerjaan, pihak yang menyerahkan (karyawan aktif), nama dan jabatan penerima, serta catatan internal yang tidak dicetak.
- Semua isian dapat diubah selama Draft. Setelah dokumen bertanda tangan diunggah, BAST berstatus Ditandatangani dan terkunci.
- Tab BAST di halaman project hanya menampilkan daftar; pembuatan lewat menu BAST.

## 15. Table Per Resource

### 15.1 User

Kolom: `name`, `email`, `employee.name`, role Spatie, `created_at`.

### 15.2 MsCompany

Kolom: `logo`, `code`, `name`, `legal_name`, `parent.name`, `picEmployee.name`, `active`, audit.

### 15.3 MsEmployee

Kolom: `code`, `name`, `position`, `company.name`, `email`, `active`, audit.

### 15.4 MsClient

Kolom: `code`, `name`, `picEmployee.name` (PIC Internal), `email` (Email Umum), `phone` (Telepon Umum), `active`, audit.

### 15.5 MsProjectType

Kolom: `code`, `name`, `company.name`, `active`, audit.

### 15.6 MsProjectWorkflow (tab Tahap Pekerjaan)

Kolom: `sequence` (No), `name` dengan `description` di bawahnya, `progress_weight`, `work_detail` (bulleted), `active`. Tanpa paginasi.

Baris Rangkuman: jumlah tahap, total bobot (harus 100%), jumlah poin detail pekerjaan beserta tahap tanpa detail, jumlah tahap aktif.

### 15.7 MsItemCategory

Kolom: `code`, `name`, `active`, audit.

### 15.8 MsItem

Kolom: `code`, `name`, `category.name`, `project_category` (badge Alur Kerja; kosong = Semua), `image`, `active`, audit.

Filter list berdasarkan kategori item (`item_category_id`) dan alur kerja (`project_category`).

### 15.9 MsUnit

Kolom: `code`, `name`, `type`, `active`, audit.

### 15.10 MsBankAccount

Kolom: `code`, `name` (Label Rekening), `bank_name`, `account_number`, `account_name`, `active`, audit.

### 15.11 MsStatus

Kolom: `type`, `code`, `name`, `active`, audit.

### 15.12 TransQuotationHd

Kolom: `code`, `transaction_date`, `client.name`, `projectType.name`, `grand_total`, `status.name`, audit.

### 15.13 TransProjectHd

Kolom: nomor, nama, klien, tipe project, PIC, progress, status, tanggal mulai, dan tanggal selesai. Filter mengikuti status, tipe, dan rentang tanggal mulai. Unduh Excel memakai filter aktif.

### 15.14 TransInvoiceHd

Kolom: `code`, `transaction_date`, `due_date`, `project.code`, `client.name`, `grand_total`, `status.name`, audit.

### 15.15 TransPayment

Kolom: `code`, `transaction_date`, `invoice.code`, `amount`, `payment_method`, `status.name`, audit.

### 15.16 BAST

Kolom: nomor, tanggal, project (kode dan nama), nama pekerjaan, klien, dan status. Filter mencakup status serta rentang tanggal, dan diterapkan juga pada ekspor.

## 16. Infolist Per Resource

Semua infolist memiliki minimal section `Informasi Utama` dan `Audit Data`. Susunan field mengikuti standar dua kolom §7.1; deskripsi dan teks panjang memakai lebar penuh.

### 16.1 User

Tampilkan: nama, email, karyawan, avatar, role, tanggal dibuat.

### 16.2 MsCompany

Tampilkan: kode, nama, nama legal, email, telepon, alamat, kode pos, logo, deskripsi, induk, PIC karyawan, status aktif, audit data.

### 16.3 MsEmployee

Tampilkan: kode, nama, jabatan, perusahaan, email, telepon, status aktif, audit data, serta relation manager Dokumen Karyawan.

### 16.4 MsClient

Tampilkan: kode, nama, PIC Internal, Email Umum, Telepon Umum, alamat, deskripsi, status aktif, audit data, serta relation manager Kontak Klien dan Dokumen Klien.

### 16.5 MsProjectType

Tampilkan: kode, nama, alur kerja, perusahaan, status aktif, audit data, lalu tab Tahap Pekerjaan (kecuali Support Service).

### 16.6 MsProjectWorkflow

Modal Lihat dari tab Tahap Pekerjaan, dua kolom: Urutan | Bobot, Nama Tahap | Aktif, Deskripsi (full span), Detail Pekerjaan (full span), Dibuat Oleh | Diubah Oleh.

### 16.7 MsItemCategory

Tampilkan: kode, nama, deskripsi, status aktif, audit data.

### 16.8 MsItem

Tampilkan: kode, nama, kategori, alur kerja, gambar, deskripsi, daftar unit (relation manager), status aktif, audit data.

### 16.9 MsUnit

Tampilkan: kode, nama, tipe, deskripsi, status aktif, audit data.

### 16.10 MsBankAccount

Tampilkan: kode, Label Rekening, nama bank, nomor rekening, nama pemilik, deskripsi, status aktif, audit data.

### 16.11 MsStatus

Tampilkan: tipe entitas, kode, nama, deskripsi, status aktif, audit data.

### 16.12 TransQuotationHd

Tampilkan: kode, tanggal transaksi, klien, tipe project, perusahaan penerbit, skema pembayaran, catatan, nominal (subtotal/vat/discount/grand total), status, item (relation manager), termin (relation manager), audit data.

### 16.13 TransProjectHd

Tampilkan: kode, tanggal transaksi, quotation sumber, klien, perusahaan, tipe project, PIC karyawan, nama project, tanggal mulai, tanggal selesai, progress, catatan, status, tahap (relation manager), log monitoring (relation manager read-only), audit data.

### 16.14 TransInvoiceHd

Tampilkan: kode, tanggal transaksi, project, quotation, klien, perusahaan penerbit, rekening tujuan, jatuh tempo, nominal (subtotal/vat/grand total), catatan, status, termin (relation manager), pembayaran (relation manager), audit data.

### 16.15 TransPayment

Tampilkan: kode, tanggal transaksi, invoice, nominal, metode pembayaran, nomor referensi, bukti pembayaran, catatan, status, audit data.

## 17. Relation Manager

### 17.1 MsClientResource → ContactsRelationManager dan DocumentsRelationManager

`ContactsRelationManager` mengelola banyak `MsClientContact` melalui relasi `contacts`. Form berisi nama kontak (wajib), jabatan, email, telepon, dan toggle Kontak Utama. `SaveClientContactService` memastikan maksimal satu kontak utama per client saat create/edit. Tabel menampilkan data kontak dan penanda utama. `ms_client.email` dan `ms_client.phone` tetap menjadi kontak umum perusahaan; `pic_employee_id` tetap PIC internal.

`DocumentsRelationManager` mengelola `MsDocument` melalui relasi polymorphic `documents`. Form hanya meminta Nama Dokumen, Catatan (opsional), dan File (wajib); **`ref_type` dan `ref_id` diisi otomatis oleh relasi**, tidak ditampilkan di form maupun tabel. Saat ini alias `client` dipetakan ke `MsClient` di `AppServiceProvider`; employee dan project belum memiliki UI dokumen. Tabel dokumen menampilkan nama dan waktu unggah.

Dokumen client disimpan secara private pada disk `local` di `documents/client/{client_id}`. Upload menerima PDF, JPEG, dan PNG maksimal 10 MB serta mengaktifkan `preventFilePathTampering()`. Action **Lihat Gambar** membuka gambar di modal; **Lihat PDF** membuka URL sementara di tab baru (berlaku 5 menit); **Unduh** mengirim file dari disk private. Action hanya muncul untuk file yang ada dan sesuai pemilik client. Menghapus baris memakai soft delete; file fisik tidak otomatis dihapus.

Migration `ms_client_contact` dan `ms_document` sudah dibuat tetapi belum dijalankan, sehingga alur UI upload dan preview belum diuji terhadap database.

### 17.2 MsItemResource → UnitsRelationManager

Mengelola `MsItemUnit`.

Form memilih `unit_id` dari Unit aktif yang belum terdaftar, lalu mengisi `conversion` (default `1`). Unit master dibuat manual. `is_base` dan `active` diisi oleh server. Konversi unit dasar selalu `1`; konversi unit tambahan dapat diedit.

Table kolom: `unit.name`, `is_base`, `conversion`, `active`, audit. Aksi Edit mengubah konversi; aksi Hapus hanya tersedia pada unit alternatif.

Catatan:

- Pasangan (`item_id`, `unit_id`) unik. Unit yang pernah dihapus sementara dipulihkan bila ditambahkan lagi.
- Unit pertama otomatis menjadi dasar dan unit berikutnya tidak. Penambahan, perubahan konversi, dan penghapusan memakai `ManageItemUnitsService` agar aturan tetap berlaku pada aksi UI dan import.
- Import Item mewajibkan `Kode Unit Dasar` yang merujuk Unit aktif dan membuat Item serta relasi unit dalam satu transaksi. Unit tambahan diatur di halaman Item.

### 17.3 TransQuotationHdResource → ItemsRelationManager

Mengelola `TransQuotationDt`.

Form field:

- `item_id` (select relasi ke `MsItem`)
- `unit_id` (select relasi ke `MsUnit`, dibatasi per item)
- `qty` (integer)
- `unit_price` (decimal 20,6)
- `discount` (decimal 20,6)
- `total_price` (decimal 20,6, dihitung otomatis)
- `notes`

Table kolom: `item.name`, `unit.name`, `qty`, `unit_price`, `discount`, `total_price`.

Catatan:

- `total_price` dihitung di form berdasarkan `qty`, `unit_price`, dan `discount`.
- Perubahan item menghitung ulang subtotal/grand_total di header.

### 17.4 TransQuotationHdResource → TermsRelationManager

Mengelola `TransQuotationTerm`.

Form field:

- `sequence` (integer)
- `term_name`
- `percentage` (integer 0–100)
- `amount` (decimal 20,6, dihitung dari persentase × grand total)
- `progress_threshold` (integer 0–100)
- `notes`
- `status_id` (select dibatasi `MsStatus::where('type', 'term')`)

Table kolom: `sequence`, `term_name`, `percentage`, `amount`, `progress_threshold`, `status.name`.

Catatan:

- (`quotation_hd_id`, `sequence`) unik.
- Total `percentage` harus 100 sebelum quotation bisa di-send (BR-01).

### 17.5 TransProjectHdResource → StagesRelationManager

Mengelola `TransProjectDt` project Konsultan dan Konstruksi lama tanpa planning. Project Konstruksi berplanning memakai `ConstructionStagesRelationManager` (§17.5a).

Form field:

- `sequence`
- `work_name`
- `progress_weight` (integer 0–100)
- `status_id` (select dibatasi `MsStatus::where('type', 'project_dt')`)
- `start_date`
- `end_date`
- `notes`
- `editable` (toggle)

Table kolom: `sequence`, `work_name`, `progress_weight`, `status.name`, `start_date`, `end_date`, `editable`.

Catatan:

- Perubahan `status_id` memicu pembuatan baris `TransProjectMonitoring` secara otomatis (BR-10).
- Tahap dengan `editable = false` (karena sudah masuk invoice) hanya boleh diubah oleh role override, wajib dengan alasan (FR-25).

### 17.5a TransProjectHdResource → ConstructionStagesRelationManager

Tab **Tahap** project Konstruksi berplanning (paket tahap bertingkat 04). Kolom dari kiri: No (`1`, `1.1`), Nama + poin, Bobot (efektif untuk sub), Rencana, Status (`2 dari 3 selesai` untuk tahap induk, Terlambat bila lewat rencana), Tgl Selesai + pencentang, **Tagihan** (nomor invoice yang mengunci + Belum Dibayar/Lunas), lalu **Selesai** (checkbox, menempel di kanan). Klik checkbox membuka modal Tandai selesai (tanggal selesai, catatan, dampak progres) atau Batalkan status selesai (alasan wajib); baris terkunci, project terkendala/tidak berjalan, dan tahap induk membuka alert penjelasan. Aksi baris: Lihat (Grid 2), Override (baris daun terkunci).

Halaman project Konstruksi juga menampilkan section **Ringkasan Konstruksi** (baris alur + 4 kartu) dan **Jadwal Pelaksanaan (Gantt)** dari `BuildStageGanttService`. Halaman Planning menampilkan tabel bertingkat (aksi **Sub**), grid Gantt yang tanggalnya bisa diketik dan barnya bisa diseret (Draft), menu **Excel & Salin** (Unduh Excel, Import Excel dengan pratinjau, Salin dari Project Lain), dan **Buat Revisi** (Final).

### 17.6 TransProjectHdResource → MonitoringRelationManager

Menampilkan `TransProjectMonitoring` — **read-only, append-only log**.

Table kolom: `created_at`, `project_dt.work_name`, `log_type`, `statusBefore.name`, `statusAfter.name`, `progress_before`, `progress_after`, `notes`, `createdBy.name`.

Catatan:

- **Tidak ada** `CreateAction`, `EditAction`, atau `DeleteAction` di relation manager ini.
- Log dibuat otomatis dari event perubahan tahap, bukan input manual.
- Koreksi dibuat sebagai log baru (BR-10).

### 17.7 TransInvoiceHdResource → TermsRelationManager

Mengelola `TransInvoiceDt`.

Form field:

- `quotation_term_id` (select relasi ke `TransQuotationTerm`, dibatasi termin project terkait dengan status Ready to Bill)
- `sequence`
- `description`
- `percentage` (integer, snapshot dari termin)
- `amount` (decimal 20,6, snapshot dari termin)

Table kolom: `sequence`, `quotationTerm.term_name`, `percentage`, `amount`.

Catatan:

- Satu termin hanya boleh masuk satu invoice aktif.
- Pembuatan baris memicu lock tahap Completed terkait termin tersebut.

### 17.8 TransInvoiceHdResource → PaymentsRelationManager

Menampilkan `TransPayment` terkait invoice. Read-write bila status invoice masih aktif.

Table kolom: `code`, `transaction_date`, `amount`, `payment_method`, `status.name`, `reference_no`, `payment_proof`.

Catatan:

- Hanya payment berstatus Confirmed yang dihitung ke pelunasan.
- Invoice otomatis Paid saat total payment Confirmed ≥ `grand_total`.

## 18. Catatan Khusus Repo

- Database mengikuti `docs/database.md`.
- Nama tabel domain memakai prefix `ms_` dan `trans_` tanpa pluralisasi Laravel.
- Model domain wajib menulis `protected $table` eksplisit.
- Model domain memakai `protected $guarded = ['id'];`, bukan `$fillable`; `MsDocument` juga melindungi `ref_type` dan `ref_id`.
- Resource `User` mengarah ke tabel auth bawaan `users`, bukan `admin`.
- Permission panel dikelola Spatie Permission.
- Semua tabel domain memakai soft delete dari `$this->addAuditColumns($table);`.
- Semua resource domain harus mengaktifkan query tanpa `SoftDeletingScope` agar data trashed bisa dikelola dari Filament.
- Kolom `active` digunakan untuk status aktif/nonaktif data master (FR-07); data nonaktif tidak tersedia di transaksi baru tapi tetap terlihat di histori.
- Field upload wajib memakai `FileUpload` dan `directory()` sesuai mapping (§13). Dokumen klien memakai disk private `local`.
- Kolom nominal Rupiah bertipe `decimal(20, 6)` di database dan di-cast `decimal:6` di model.

## 19. Catatan Aman Testing dan Database

- Jangan menjalankan `migrate:fresh`, `migrate:fresh --seed`, atau `db:wipe` pada database lokal yang berisi data kerja tanpa backup.
- Testing resource hanya lewat E2E Playwright (SQLite sementara di `tests/e2e/start-server.sh`). Jangan menjalankan `php artisan test`; lihat [testing-safety.md](../testing-safety.md).
- Pastikan storage link sudah dibuat sebelum mengetes upload gambar (`php artisan storage:link`).
- **Trait `AuditedBySoftDelete` melempar `RuntimeException` jika tidak ada user login.** Di seeder, console command, atau test, panggil `Auth::setUser($user)` sebelum menyimpan model domain. Jangan andalkan fallback user ID — fallback itu sudah dihapus.
- Pastikan akun super admin dibuat lewat seeder sebelum panel dipakai, dan `Auth::setUser()` dipanggil sebelum seeder master lain berjalan.

## 20. Urutan Pengerjaan

Urutan implementasi resource:

1. Install Filament dan buat panel admin.
2. Install Spatie Permission dan pasang `HasRoles` pada model `User`.
3. Pastikan model dan migration sesuai `docs/database.md` (urutan migration lihat `database.md` §6).
4. Seed `MsStatus` dengan 25 status awal (SRS §6.1); seed super admin + `Auth::setUser()`.
5. Generate `UserResource`.
6. Generate resource master data: `MsCompany`, `MsEmployee`, `MsClient`, `MsProjectType`, `MsProjectWorkflow`, `MsItemCategory`, `MsItem`, `MsUnit`, `MsBankAccount`, `MsStatus`.
7. Generate resource penjualan: `TransQuotationHd` + relation manager item & term.
8. Generate resource project: `TransProjectHd` + relation manager stage & monitoring (read-only).
9. Generate resource keuangan: `TransInvoiceHd` + relation manager term & payment; `TransPayment` standalone.
10. Tambahkan policy atau permission gate sesuai role Spatie.
11. Tambahkan custom action untuk transisi status (Send/Approve/Reject quotation, Void invoice, dll.).

Alasan:

- Status dan user harus siap duluan karena hampir semua resource bergantung pada keduanya.
- Master data dan relasi dibuat sebelum transaksi.
- Transaksi dikerjakan sesuai alur bisnis: quotation → project → invoice → payment.
- Permission dan custom action dirapikan setelah panel admin berjalan.
