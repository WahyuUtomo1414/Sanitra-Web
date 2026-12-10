# Arsitektur

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Aplikasi Laravel 13 dengan panel Filament 5 di `/dashboard`, PHP 8.4, dan MySQL. Tidak ada API publik dan tidak ada framework frontend terpisah. Aplikasi berjalan tanpa queue worker: email dari halaman dikirim setelah halaman merespons (`defer()`).

## 2. Lapisan

| Lapisan | Lokasi | Tugas |
| --- | --- | --- |
| Halaman | `app/Filament` | Form, tabel, tombol, dan izin. Memanggil service |
| Service | `app/Services/<Domain>` | Aturan bisnis, perubahan status, dan perhitungan |
| Model | `app/Models` | Relasi, cast, dan scope |
| Observer | `app/Observers` | Penjaga data yang berlaku dari jalur mana pun |
| Enum | `app/Enums` | Status, role, kategori, dan prefix kode |

**Aturan bisnis ditulis di service, bukan di halaman atau observer.** Service dipanggil secara eksplisit, sehingga urutan kejadiannya terbaca dari kode.

## 3. Pola service

- Satu class untuk satu tindakan, umumnya dengan method `execute()`.
- Perubahan data berjalan di `DB::transaction()`. Baris yang menentukan keputusan dibaca ulang dengan `lockForUpdate()`.
- Pelanggaran aturan dilempar sebagai `DomainException`; input yang salah sebagai `ValidationException`. Pesannya berbahasa Indonesia karena langsung dibaca pengguna.
- Email didaftarkan lewat `DB::afterCommit()`, sehingga tidak terkirim bila transaksi batal.

Di halaman Filament, service dipanggil lewat trait `NotifiesServiceErrors`:

```php
$this->runServiceAction($action, fn () => app(ConfirmPaymentService::class)->execute($record));
```

Trait ini menampilkan pesan sebagai notifikasi dan membiarkan modal tetap terbuka. Halaman Create dan Edit memakai `notifyServiceError()`.

## 4. Status

Status disimpan sebagai `status_id` ke `ms_status`, dan dicari dengan pasangan `type` dan `code`. Kodenya ada di `app/Enums/Status`, tipenya di `StatusType`. Jangan menulis id status langsung, karena nilainya bisa berbeda di tiap database.

Daftar lengkap ada di [erd.md](../diagram/erd.md) §9, transisinya di [state.md](../diagram/state.md).

## 5. Perbedaan per alur kerja

Perilaku project bercabang dari `ms_project_type.category` (enum `ProjectCategory`), misalnya lewat `$project->isConstruction()`. Jangan mencocokkan nama tipe project, karena nama bisa diubah pengguna.

## 6. Kode dokumen

`GenerateCodeService::next()` mengambil nomor dari `sys_code_sequence` dengan penguncian baris.

| Jenis | Format | Nomor kembali ke 1 |
| --- | --- | --- |
| Master | `CLI0001` | Tidak pernah |
| Transaksi | `QUO/26/12/0001` | Tiap bulan |

Prefix ada di `AutoCodePrefix`. Nomor hanya dikembalikan (`releaseIfLatest()`) bila yang dibuang adalah nomor terakhir pada periodenya.

## 7. Trait bersama

| Trait di `app/Traits` | Fungsi |
| --- | --- |
| `AuditedBySoftDelete` | Mengisi `created_by`, `updated_by`, `deleted_by` |
| `LogsMasterActivity` | Mencatat perubahan ke Activity Log; dipakai master dan transaksi |
| `BlocksDeletingWhenReferenced` | Menolak penghapusan master yang masih dipakai |
| `TouchesHeaderAfterDetailSave` | Memperbarui header saat detail disimpan |
| `HasTwoLevelStages` | Tahap dan sub-pekerjaan Konstruksi |
| `MasterTableColumns`, `TransactionTableColumns` | Kolom baku untuk migration |
| `NotifiesServiceErrors` | Menampilkan error service |
| `ValidatesImportRow` | Validasi baris import Excel |

## 8. Jebakan

- **`AuditedBySoftDelete` butuh pengguna login.** Di console ia memakai user id 1; di luar itu ia melempar error.
- **Kanal email Laravel tidak mengisi penerima bila `toMail()` mengembalikan Mailable.** Pakai `SanitraMail::toNotifiable()`.
- **Lazy loading hanya dicatat di lokal.** Cari `Lazy loading:` di `storage/logs/laravel.log` setelah menambah kolom relasi ke tabel.
- **Relasi polymorphic memakai alias** dari `AppServiceProvider`: `client`, `employee`, `project`, `project_issue`, `service_daily`. Pemilik dokumen baru harus didaftarkan di sana.
