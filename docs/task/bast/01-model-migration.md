# Task 01 — Model dan Migration BAST

**Tujuan:** membuat lima tabel BAST beserta model, enum, dan data status.

> **Agent hanya membuat file migration dan seeder. Jangan jalankan `php artisan migrate` atau `db:seed`.** Pemilik project yang menjalankannya.

**Contoh yang ditiru:** migration master `database/migrations/2026_10_03_140007_create_ms_project_workflow_table.php` (trait `App\Traits\MasterTableColumns`), migration transaksi `2026_10_11_163138_create_trans_project_hd_table.php` (trait `App\Traits\TransactionTableColumns`), model `app/Models/MsProjectWorkflow.php` dan `app/Models/TransProjectHd.php`.

## 1. Migration

Buat lima migration dengan `php artisan make:migration <nama> --no-interaction`, dalam urutan ini.

### 1.1 `create_ms_bast_item_table` (trait master)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `code` | string(50), unique | Otomatis, awalan `BI` |
| `question` | string(255) | Teks butir |
| `description` | text, nullable | Penjelasan untuk pengisi |
| `allow_photo` | boolean, default false | |
| kolom audit | `$this->addAuditColumns($table)` | Termasuk `active` |

### 1.2 `create_ms_bast_template_table` (trait master)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `code` | string(50), unique | Diisi manual |
| `name` | string(128) | Misalnya BAST I |
| `project_type_id` | FK → `ms_project_type`, nullable | Kosong = semua tipe |
| `document_title` | string(255) | Judul yang tercetak di PDF |
| `description` | text, nullable | |
| kolom audit | `$this->addAuditColumns($table)` | |

### 1.3 `create_ms_bast_template_dt_table` (trait master)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `template_id` | FK → `ms_bast_template` | |
| `bast_item_id` | FK → `ms_bast_item` | |
| `sequence` | unsigned int | |
| `is_required` | boolean, default true | |
| kolom audit | `$this->addAuditColumns($table)` | |

Unique: `(template_id, bast_item_id)`.

### 1.4 `create_trans_bast_hd_table` (trait transaksi)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `code` | string(50), unique | Otomatis, awalan `BAST` |
| `transaction_date` | date | |
| `ref_type` | string(50) | Alias morph, sekarang `project` |
| `ref_id` | unsigned bigint | |
| `template_id` | FK → `ms_bast_template` | |
| `client_id` | FK → `ms_client` | Dari project |
| `handover_by` | FK → `ms_employee` | Pihak yang menyerahkan |
| `receiver_name` | string(128) | Perwakilan client |
| `receiver_position` | string(128) | |
| `signed_file_path` | string, nullable | |
| `notes` | text, nullable | |
| kolom audit | `$this->addAuditColumns($table)` | Termasuk `status_id` |

Index: `(ref_type, ref_id)` dan `(status_id, transaction_date)`.

### 1.5 `create_trans_bast_dt_table` (trait transaksi, tanpa status)

Panggil `$this->addAuditColumns($table, false)`.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `bast_hd_id` | FK → `trans_bast_hd` | |
| `bast_item_id` | FK → `ms_bast_item` | Asal butir |
| `sequence` | unsigned int | |
| `question` | string(255) | Salinan teks butir |
| `is_required` | boolean | Salinan |
| `allow_photo` | boolean | Salinan |
| `answer` | string(10), nullable | `ya` atau `tidak` |
| `notes` | text, nullable | |
| `photo_path` | string, nullable | |
| kolom audit | lihat di atas | |

Unique: `(bast_hd_id, sequence)`.

- [x] Buat kelima migration. Jangan dijalankan.

## 2. Enum

- [x] `app/Enums/StatusType.php`: tambah `case Bast = 'bast';`.
- [x] Buat `app/Enums/Status/BastStatus.php` mengikuti pola `ProjectStatus`: `Draft = 'draft'` (`'Draft'`, `'gray'`), `Complete = 'complete'` (`'Lengkap'`, `'info'`), `Signed = 'signed'` (`'Ditandatangani'`, `'success'`); `type()` mengembalikan `StatusType::Bast`.
- [x] Buat `app/Enums/BastAnswer.php`: `Ya = 'ya'`, `Tidak = 'tidak'`, dengan `label()` (`'Ya'`, `'Tidak'`).
- [x] `app/Enums/AutoCodePrefix.php`: tambah `case MsBastItem = 'BI';` di kelompok master dan `case TransBastHd = 'BAST';` di kelompok transaksi. Method `format()` menentukan format dari awalan nama case (`Trans…`), jadi tidak perlu diubah.
- [x] `database/seeders/StatusSeeder.php`: tambah `BastStatus::class` ke daftar.

## 3. Model

Buat dengan `php artisan make:model <Nama> --factory --no-interaction`.

- [x] `MsBastItem`: trait `AuditedBySoftDelete`, `LogsMasterActivity`, `SoftDeletes`; `$table = 'ms_bast_item'`; `$guarded = ['id']`; cast `active` dan `allow_photo` ke boolean.
- [x] `MsBastTemplate`: trait yang sama; `$table = 'ms_bast_template'`; relasi `projectType()` dan `items(): HasMany` (ke `MsBastTemplateDt`, urut `sequence`).
- [x] `MsBastTemplateDt`: `$table = 'ms_bast_template_dt'`; relasi `template()` dan `bastItem()`; cast `is_required` ke boolean.
- [x] `TransBastHd`: trait `AuditedBySoftDelete`, `HasFactory`, `SoftDeletes`; `$table = 'trans_bast_hd'`; cast `transaction_date` ke date; relasi `reference(): MorphTo` (`morphTo('reference', 'ref_type', 'ref_id')`), `template()`, `client()`, `handoverBy()` (ke `MsEmployee`), `status()`, `items(): HasMany` (ke `TransBastDt`, urut `sequence`).
- [x] `TransBastDt`: `$table = 'trans_bast_dt'`; cast `is_required` dan `allow_photo` ke boolean, `answer` ke `BastAnswer`; relasi `bast()` dan `bastItem()`.
- [x] `TransProjectHd`: tambah relasi `basts(): MorphMany` (`morphMany(TransBastHd::class, 'reference', 'ref_type', 'ref_id')`).
- [x] `app/Providers/AppServiceProvider.php` → `Relation::morphMap()`: tambah `'project' => TransProjectHd::class`.

Cek dulu apakah trait `LogsMasterActivity` dipakai semua model master lain; bila ya, pakai juga di tiga model master BAST.

## 4. Seeder contoh

- [x] Buat `database/seeders/BastSeeder.php` berisi data awal minimal dengan `updateOrCreate`: empat butir contoh dan satu template `BAST-PEKERJAAN` (tanpa tipe project) yang memakai keempatnya, tiga wajib dan satu opsional yang mengizinkan foto.
- [x] Daftarkan `BastSeeder` di `SanitraMasterSeeder` setelah `ProjectSeeder`. Data ini dipakai test E2E.

## 5. Dokumentasi

- [x] `docs/database.md`: tambah bagian untuk kelima tabel, dan perbarui daftar status serta daftar tabel.

## Verifikasi

- `php artisan migrate:status`: kelima migration berstatus `Pending` (terbaca, belum dijalankan).
- Baca ulang tiap migration: kolom dan tipe sama dengan tabel di file ini, urutan file sesuai urutan foreign key, dan `down()` membalik `up()`.
- Enum `BastStatus` berisi `draft,complete,signed`.
- `php -l` dan `vendor/bin/pint --dirty --format agent`.

## Selesai bila

Kelima file migration tersedia dan belum dijalankan, dan model beserta relasinya sudah ditulis.

Verifikasi statis selesai. `migrate:status` dilewati sesuai larangan perintah migration pada sesi ini.
