# Database

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Database aplikasi adalah MySQL. Test E2E memakai SQLite sementara, jadi migration harus jalan di keduanya. Tabel dan kolom per modul digambar di [erd.md](../diagram/erd.md); dokumen ini hanya berisi aturan mainnya.

## 2. Penamaan

| Awalan atau akhiran | Arti |
| --- | --- |
| `ms_` | Master |
| `trans_` | Transaksi |
| `sys_` | Sistem: nomor kode, log import, log error |
| `_hd` dan `_dt` | Header dan detail |

Nama tabel domain berbentuk tunggal, sehingga setiap model menulis `protected $table`.

## 3. Kolom baku

| | Master (`MasterTableColumns`) | Transaksi (`TransactionTableColumns`) |
| --- | --- | --- |
| `active` | Ya | Tidak |
| `status_id` | Tidak | Ya |
| `created_by`, `updated_by`, `deleted_by` | Ya | Ya |
| `created_at`, `updated_at`, `deleted_at` | Ya | Ya |

Pasang trait di class migration, lalu panggil `$this->addAuditColumns($table)` setelah kolom domain. `trans_project_monitoring` adalah log yang hanya ditambah, jadi tidak memakai pola ini.

## 4. Tipe data

- **Uang:** `decimal(20, 6)`. Tampilan dibulatkan ke rupiah penuh, nilai tersimpannya tidak.
- **Persentase termin:** desimal sejak 24 November 2026, karena termin bulanan Support Service tidak selalu bulat.
- **Daftar poin pekerjaan:** JSON berisi array teks.
- **Dokumen lampiran:** `ms_document`, polymorphic lewat `ref_type` dan `ref_id`.

## 5. Yang dijaga database dan yang dijaga service

| Aturan | Penjaga |
| --- | --- |
| Satu Sales Order per quotation, satu project per Sales Order | Unique index |
| Pasangan `type` dan `code` status tidak dobel | Unique index |
| Total termin dan total bobot 100% | Service |
| Satu termin hanya di satu invoice aktif | Service, dengan `lockForUpdate()` |
| `status_id` sesuai tipe entitasnya | Service |

Termin tidak bisa dibuat unik di tabel detail invoice, karena termin dari invoice yang dibatalkan boleh ditagih lagi.

## 6. Mengubah struktur

1. Buat migration baru. Jangan mengubah migration yang sudah dijalankan. Pengecualiannya perapian 14 Des 2026, yang melebur perubahan ke file create dengan nama file tetap; lihat [migration-squash.md](migration-squash.md).
2. Bila ada status baru, tambahkan di enum; `StatusSeeder` membacanya dari sana. Case yang dihapus dari enum dinonaktifkan (`active = false`) oleh `StatusSeeder`, barisnya tidak dihapus.
3. Perbarui [erd.md](../diagram/erd.md).
4. Sebutkan perintah yang perlu dijalankan. Di database lokal dan server, `migrate` dan `db:seed` dijalankan pemilik project.

## 7. Jebakan

- **Unique index juga mengenai baris yang sudah di-soft delete.** Saat mengurutkan ulang planning, baris dipindah ke nomor sementara dulu.
- **Nama index MySQL maksimal 64 karakter.** Beri nama sendiri bila nama otomatisnya kepanjangan.
- **Kolom TEXT maksimal 65.535 byte.** Semua `Textarea` dibatasi 5.000 karakter di `AppServiceProvider`.
- **`migrate:fresh`, `migrate:refresh`, `migrate:rollback`, dan `db:wipe` dilarang** di database lokal tanpa izin pemilik project. Lihat [testing-safety.md](../testing-safety.md).
