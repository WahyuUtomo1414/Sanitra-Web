# Task

> **Rancangan, bukan acuan perilaku aplikasi.** Folder ini berisi rencana kerja sebelum fitur dibuat, dan sebagian sudah berubah saat dikerjakan. Perilaku yang berlaku ada di [modul/](../README.md), status terbaru di [status.md](../status.md), dan aturan kerja di [mulai-kerja.md](../panduan/mulai-kerja.md). Folder ini tetap di sini karena dirujuk komentar kode.

Daftar pekerjaan untuk membawa aplikasi ke SRS v2.0. Setiap folder adalah satu paket kerja.

**Status per 22 November 2026** (catatan saat itu). Per 16 Desember 2026 kelima paket di tabel ini sudah di `main`, migration-nya sudah dirapikan (66 → 37 file) dan berjalan di lokal serta staging. Status terbaru ada di [status.md](../status.md).

| Paket | Kondisi |
| --- | --- |
| Konsultan | Selesai (15 November), lalu disesuaikan: role Admin dan PPIC, detail pekerjaan berbentuk JSON, pesan error di modal, email notifikasi. Semua migration dan seeder sudah dijalankan. Spec E2E (`konsultan-project`, `trans-project-hd`, `quotation-to-so`) lulus 22 November (2x run penuh). |
| BAST | Dirombak 16 November menjadi satu tabel `trans_bast` mengikuti contoh dokumen Sanitra. Spesifikasinya di [bast/README.md](bast/README.md). Migration, seeder status, dan permission sudah dijalankan (21 November). Spec E2E lulus 2 test di project Teknis. |
| Konstruksi | Paket A (checklist tahap, kendala, BAST I/II, alur kerja tipe project) dikerjakan 21 November di branch `feat/kontruksi`, migration belum dijalankan di MySQL lokal; spec E2E lulus di server E2E 22 November (2x run penuh). Paket B (Planning) dan C (Kurva S) termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag. Rancangan: [konstruksi/](konstruksi/README.md), acuan [bisnis-type/konstruksi.md](../riwayat/bisnis-type/konstruksi.md). |
| Template Termin | Dikerjakan 24 November 2026 di `main`: master skema termin (2 tabel), tombol Pakai Template di quotation, penanda retensi, 4 template awal. Migration dan seeder belum dijalankan di MySQL lokal. Rancangan: [termin/](termin/README.md). |
| Support Service | Masuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar). Rancangan dan paket task 24 November 2026; diimplementasikan di branch `feat/support-service` (kontrak, periode bulanan, LKH mobile, Laporan Pemeliharaan, hold lewat kendala). Migration dan seeder belum dijalankan di MySQL lokal. Rincian: [support-service/](support-service/README.md). |

| Folder | Isi |
| --- | --- |
| [konsultan/](konsultan/README.md) | Alur project Konsultan dan kendala project |
| [bast/](bast/README.md) | Modul BAST satu tabel |
| [konstruksi/](konstruksi/README.md) | Alur project Konstruksi: checklist tahap, Planning, Kurva S |
| [termin/](termin/README.md) | Template Termin (master skema termin) dan Pakai Template di quotation |
| [support-service/](support-service/README.md) | Kontrak layanan IPAL, Lembar Kerja Harian, Laporan Pemeliharaan per periode |
| [konstruksi-bertingkat/](konstruksi-bertingkat/README.md) | Tahap Konstruksi 2 level (tahap dan sub-pekerjaan), progres per sub-pekerjaan, Gantt, kemudahan input planning. Dirancang 29 November 2026, branch `feat/konstruksi-tahap-bertingkat` |
| [portal-client/](portal-client/README.md) | Panel `/portal` untuk klien Konsultan dan Konstruksi: lihat progres, Gantt, Kurva S, BAST. Dirancang 12 Desember 2026, dikerjakan 15 Desember 2026, di-merge ke `main` dan dideploy ke staging 16 Desember 2026 (E2E portal 7/7, Chromium penuh 156 lulus) |
| [migrasi-data-lama/](migrasi-data-lama/README.md) | Import project lama yang masih berjalan dari Excel (satu file satu project) lewat tabel penampung dan validasi. Dirancang 12 Desember 2026, **belum dikerjakan** (Penawaran Tambahan 2, perkiraan ±16 hari kerja, harus selesai sebelum go live) |

**Jangan mengerjakan dua paket secara paralel** (dua agent sekaligus). Paket-paket ini mengubah file yang sama: `StatusSeeder`, `StatusType`, `AutoCodePrefix`, `RoleSeeder`, `config/filament-shield.php`, dan `AppServiceProvider`.

## Aturan umum untuk agent

Aturan ini berlaku di semua paket dan sejalan dengan [agent-briefing.md](../riwayat/agent-briefing.md) bagian "LARANGAN". Baca juga `CLAUDE.md` di root project.

### Sebelum mulai

1. Baca [srs.md](../srs.md): alur makro mengikuti SRS, detail teknis mengikuti dokumen task.
2. Baca `README.md` paket yang dikerjakan, lalu file task sesuai urutan nomornya.
3. Pastikan PHP 8.4 yang dipakai: jalankan `php -v`. Bila hasilnya bukan 8.4, pakai `/opt/homebrew/opt/php@8.4/bin/php` untuk semua perintah `artisan` dan `composer`.
4. Aktifkan skill `laravel-best-practices` (ada di `.claude/skills/`) sebelum menulis kode PHP.

### Yang boleh dan tidak boleh

| Boleh tanpa bertanya | Hanya bila pemilik project memerintahkan | Dilarang |
| --- | --- | --- |
| Membuat file migration dan seeder | `php artisan migrate`, `db:seed`, `shield:generate` selain `--option=policies`, `tinker` yang menulis data | `php artisan test`, `vendor/bin/phpunit`, membuat test PHPUnit |
| `php artisan make:*` dengan `--no-interaction` | Test E2E (`npm run test:e2e`, `npx playwright`), dengan preflight di [testing-safety.md](../testing-safety.md) §3.1 | `migrate:fresh`, `migrate:refresh`, `migrate:rollback`, `db:wipe` di koneksi default lokal |
| `php artisan shield:generate --option=policies` (hanya membuat file policy) | Mengubah dependency (`composer require`, `npm install`) | `php artisan config:cache` |
| `php artisan tinker` untuk membaca saja, `php artisan migrate:status` | `git push`, deploy ke staging | `git commit --amend`, `git rebase`, `git reset --hard`, `git push --force` |
| `vendor/bin/pint --dirty --format agent`, `php -l <file>`, `php artisan route:list`, `git commit` kecil per bagian logis | | |

Alasan larangan test PHPUnit: `php artisan test` pernah menghapus isi database MySQL lokal. Rinciannya di [testing-safety.md](../testing-safety.md).

### Cara kerja

- Aturan bisnis ditulis di service (`app/Services/<Domain>/XxxService::execute()`), bukan di halaman Filament. Polanya ada di [filament-lifecycle-hook.md](../riwayat/filament-lifecycle-hook.md) dan ringkasannya di [agent-briefing.md](../riwayat/agent-briefing.md) bagian "KONVENSI KODE".
- Resource Filament dibuat dengan `php artisan make:filament-resource <Model> --generate --soft-deletes --view --panel=dashboard --no-interaction`. Opsi `--generate` membaca kolom dari database, jadi untuk tabel yang migration-nya belum dijalankan, isi form, infolist, dan tabel ditulis manual.
- Ikuti struktur resource yang sudah ada, misalnya `app/Filament/Resources/TransSalesOrderHds/` dan `app/Filament/Resources/TransProjectHds/`.
- Aksi bisnis dijaga dengan `Gate::authorize()` di `visible()` **dan** di dalam closure `action()`. Error service ditampilkan lewat trait `App\Traits\NotifiesServiceErrors`.
- Setelah mengubah file PHP: `vendor/bin/pint --dirty --format agent`, lalu `php -l` pada file yang disentuh.
- Centang `- [x]` setiap item yang selesai di file task. Item yang tidak bisa dikerjakan jangan dicentang; tulis alasannya di bawah item itu.
- Catat hasil kerja di `docs/work/YYYY-MM-DD.md` (tanggal hari pengerjaan), mengikuti gaya catatan yang sudah ada.
- Bila menemukan hal yang bertentangan antara dokumen task dan kode, berhenti dan laporkan. Jangan menebak.

### Perintah database (dijalankan pemilik project)

Bila pekerjaan menambah migration, status, atau permission, agent menulis daftar perintah ini di laporan akhir lengkap dengan nama migration yang dibuat. Urutannya:

```sh
php artisan migrate
php artisan db:seed --class=StatusSeeder
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
php artisan db:seed --class=RoleSeeder
```

Sampai perintah ini dijalankan, fitur baru belum bisa dicoba di browser. Verifikasi agent terbatas pada `php -l`, Pint, `route:list`, dan membaca ulang kode; sebutkan di laporan bahwa migration belum dijalankan dan tampilan belum diperiksa.

### Commit

- Perubahan kecil di-commit langsung di `main`, dipecah per bagian logis. Branch baru hanya untuk paket besar (misalnya penawaran tambahan). Push dan deploy hanya atas perintah pemilik project (aturan diubah 16 Desember 2026).
- Pesan commit huruf kecil berbahasa Indonesia, berawalan nama paket bila relevan (`konsultan:`, `bast:`, `docs:`).
- Sebelum `git add`, jalankan `git status` dan pastikan hanya file milik pekerjaan itu yang ikut. Jangan pakai `git add -A` tanpa memeriksa.
- Jangan meng-commit `.env`, isi `storage/`, `playwright-report/`, `test-results/`, atau file unggahan.

### Laporan akhir

Pekerjaan ditutup dengan laporan berisi: file yang dibuat dan diubah, item yang belum selesai beserta alasannya, verifikasi yang dijalankan beserta hasilnya, verifikasi yang belum dijalankan (terutama test E2E), dan perintah database yang harus dijalankan pemilik project.

## Riwayat

Pengerjaan awal Konsultan dan BAST (15 November 2026) memakai aturan yang lebih ketat: branch `feat/konsultan-bast`, satu file task satu commit, dan agent dilarang menjalankan E2E sama sekali. BAST semula punya file task `01`–`05` yang dihapus saat dirombak 16 November, termasuk `BastSeeder` (jangan dijalankan). Aturan itu sudah diganti oleh bagian di atas. Prompt untuk menjalankan test yang berlaku sekarang ada di [agent-briefing.md](../riwayat/agent-briefing.md) §4 template D.
