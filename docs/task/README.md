# Task

Daftar pekerjaan untuk membawa aplikasi ke SRS v2.0. Setiap folder adalah satu paket kerja. Kedua paket dikerjakan satu agent secara berurutan: Konsultan dulu, lalu BAST.

**Status per 21 November 2026**

| Paket | Kondisi |
| --- | --- |
| Konsultan | Selesai ditulis dan di-commit (15 November), lalu disesuaikan: role Admin dan PPIC, detail pekerjaan berbentuk JSON, pesan error di modal, email notifikasi. Migration dan seeder sudah dijalankan. Spec E2E sudah ditulis, belum pernah dijalankan. |
| BAST | Dirombak 16 November menjadi satu tabel `trans_bast` mengikuti contoh dokumen Sanitra. Tidak lagi memakai file task; spesifikasinya ada di [bast/README.md](bast/README.md). Migration, seeder status, dan permission sudah dijalankan (21 November). Spec E2E lulus di project Teknis. |

Bagian "Prompt untuk agent pelaksana" di bawah adalah riwayat prompt yang sudah dipakai untuk pengerjaan awal, bukan instruksi yang berlaku sekarang.

| Urutan | Folder | Isi | Bergantung pada |
| --- | --- | --- | --- |
| 1 | [konsultan/](konsultan/README.md) | Alur project Konsultan dan kendala project | – |
| 2 | [bast/](bast/README.md) | Modul BAST satu tabel (dirombak 16 November 2026; file task `01`–`05` sudah dihapus) | `konsultan/` selesai |

**Jangan mengerjakan dua paket secara paralel** (dua agent sekaligus). Keduanya mengubah file yang sama: `StatusSeeder`, `StatusType`, `AutoCodePrefix`, `RoleSeeder`, `config/filament-shield.php`, dan `AppServiceProvider`.

## Aturan umum untuk agent

Aturan ini berlaku di semua paket. Baca juga `CLAUDE.md` di root project.

### Sebelum mulai

1. Baca [srs.md](../srs.md): alur makro mengikuti SRS, detail teknis mengikuti dokumen task.
2. Baca `README.md` paket yang dikerjakan, lalu file task sesuai urutan nomornya.
3. Pastikan PHP 8.4 yang dipakai: jalankan `php -v`. Bila hasilnya bukan 8.4, pakai `/opt/homebrew/opt/php@8.4/bin/php` untuk semua perintah `artisan` dan `composer`.
4. Aktifkan skill `laravel-best-practices` (ada di `.claude/skills/`) sebelum menulis kode PHP.

### Yang boleh dan tidak boleh

| Boleh tanpa bertanya | Dilarang tanpa perintah pemilik project |
| --- | --- |
| Membuat file migration dan seeder | `php artisan migrate` dalam bentuk apa pun, termasuk `migrate:fresh`, `migrate:refresh`, `migrate:rollback`, `db:wipe` |
| `php artisan make:*` dengan `--no-interaction` | `php artisan db:seed` dalam bentuk apa pun |
| `php artisan shield:generate --option=policies` (hanya membuat file policy) | `php artisan shield:generate` dengan opsi lain, dan `tinker` yang menulis ke database |
| `php artisan tinker` untuk membaca saja | `php artisan test`, `vendor/bin/phpunit`, `npm run test:e2e`, perintah Playwright lain |
| `php artisan migrate:status` (membaca saja) | `php artisan config:cache` |
| `vendor/bin/pint --dirty --format agent` | Mengubah dependency (`composer require`, `npm install`) |
| `php -l <file>`, `php artisan route:list` | `git push`, `git commit --amend`, `git rebase`, `git reset --hard` |
| `git commit` sesuai bagian "Commit" di bawah | Commit langsung di branch `main` |

**Agent tidak mengubah database sama sekali.** Migration dan seeder cukup ditulis sebagai file; yang menjalankannya pemilik project (lihat "Perintah database" di bawah). Alasan larangan test: `php artisan test` pernah menghapus isi database MySQL lokal. Rinciannya di [testing-safety.md](../testing-safety.md).

### Cara kerja

- Aturan bisnis ditulis di service (`app/Services/`), bukan di halaman Filament. Polanya ada di [filament-lifecycle-hook.md](../filament-lifecycle-hook.md).
- Resource Filament dibuat dengan `php artisan make:filament-resource <Model> --generate --soft-deletes --view --panel=dashboard --no-interaction`. Opsi `--generate` membaca kolom dari database. Karena migration baru belum dijalankan, hasilnya tidak akan memuat kolom atau tabel baru: lengkapi form, infolist, dan tabel **secara manual** dari daftar kolom di file task 01. Bila perintah gagal karena tabelnya belum ada, ulangi tanpa `--generate` dan tulis isinya manual.
- Ikuti struktur resource yang sudah ada, misalnya `app/Filament/Resources/TransSalesOrderHds/`.
- Aksi bisnis dijaga dengan `Gate::authorize()` di `visible()` **dan** di dalam closure `action()`.
- Setelah mengubah file PHP: `vendor/bin/pint --dirty --format agent`, lalu `php -l` pada file yang disentuh.
- Centang `- [x]` setiap item yang selesai di file task. Item yang tidak bisa dikerjakan jangan dicentang; tulis alasannya di bawah item itu.
- Catat hasil kerja di `docs/work/YYYY-MM-DD.md` (tanggal hari pengerjaan), mengikuti gaya catatan yang sudah ada.
- Bila menemukan hal yang bertentangan antara dokumen task dan kode, berhenti dan laporkan. Jangan menebak.

### Perintah database (dijalankan pemilik project, bukan agent)

Agent menulis daftar ini di laporan akhir, lengkap dengan nama migration yang dibuat. Urutannya:

```sh
php artisan migrate
php artisan db:seed --class=StatusSeeder
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
php artisan db:seed --class=RoleSeeder
```

Seeder `BastSeeder` sudah dihapus bersama perombakan BAST; jangan dijalankan.

Sampai perintah ini dijalankan, fitur baru belum bisa dicoba di browser. Karena itu verifikasi agent terbatas pada `php -l`, Pint, `route:list`, dan membaca ulang kode; agent wajib menyebut di laporan bahwa migration belum dijalankan dan tampilan belum diperiksa.

### Commit

Satu file task = satu commit. Urutannya:

1. Sebelum mulai, pastikan branch kerja `feat/konsultan-bast` aktif. Bila belum ada: `git pull --ff-only` di `main`, lalu `git switch -c feat/konsultan-bast`. Bila `git pull --ff-only` gagal, berhenti dan laporkan.
2. Commit pertama berisi dokumen perencanaan yang belum ter-commit (`docs/srs.md`, `docs/prd.md`, `docs/bisnis-type/`, `docs/task/`), dengan pesan `docs: rencana task konsultan dan bast`.
3. Setelah satu file task selesai dan verifikasinya lulus (`php -l`, Pint, dan verifikasi di file task itu), buat satu commit berisi **semua** perubahan milik file task tersebut: kode, migration, centang di file task, dokumen yang diperbarui, dan catatan `docs/work/`.
4. Baru setelah commit itu berhasil, lanjut ke file task berikutnya.

Format pesan commit, huruf kecil dan berbahasa Indonesia mengikuti riwayat repository:

| File task | Pesan commit |
| --- | --- |
| `konsultan/00-prasyarat-sales.md` | `konsultan 00: hapus dp wajib di modul sales` |
| `konsultan/01-model-migration.md` | `konsultan 01: migration dan model project serta kendala` |
| `konsultan/02-service-flow.md` | `konsultan 02: service alur project dan kendala` |
| `konsultan/03-filament-resource.md` | `konsultan 03: resource filament project` |
| `konsultan/04-permission-notifikasi.md` | `konsultan 04: permission, notifikasi, dashboard project` |
| `konsultan/05-testing-e2e.md` | `konsultan 05: spec e2e project (belum dijalankan)` |

Paket BAST tidak punya file task lagi (dirombak 16 November 2026), jadi baris `bast 01` sampai `bast 05` dihapus dari tabel ini. Pekerjaan BAST berikutnya dicommit per bagian yang masuk akal, dengan pesan berawalan `bast:`.

Aturan commit:

- Sebelum `git add`, jalankan `git status` dan pastikan hanya file milik task itu yang ikut. Jangan pakai `git add -A` tanpa memeriksa.
- Jangan meng-commit `.env`, isi `storage/`, `playwright-report/`, `test-results/`, atau file unggahan.
- Bila sebuah file task tidak selesai, tetap commit bagian yang sudah jadi dengan akhiran ` (sebagian)` di pesan, lalu berhenti dan laporkan. Jangan lanjut ke file berikutnya.
- Jangan push. Jangan mengubah commit yang sudah dibuat.

### Laporan akhir

Pekerjaan ditutup dengan laporan berisi: daftar commit (hash dan pesan), file yang dibuat dan diubah, item yang belum selesai beserta alasannya, verifikasi yang dijalankan beserta hasilnya, dan verifikasi yang belum dijalankan (terutama test E2E).

## Prompt untuk agent pelaksana

Jalankan dari folder `sanitra web`.

### Konsultan lalu BAST, satu commit per file task (riwayat, sudah dijalankan)

```text
Kerjakan paket task Konsultan lalu paket task BAST di project ini, berurutan dalam satu sesi.

PERSIAPAN
1. Baca docs/task/README.md sampai habis (aturan umum dan bagian "Commit"), lalu docs/srs.md dan docs/bisnis-type/konsultan.md.
2. Siapkan branch kerja feat/konsultan-bast sesuai bagian "Commit". Jangan bekerja di main.
3. Buat commit pertama berisi dokumen perencanaan yang belum ter-commit, dengan pesan "docs: rencana task konsultan dan bast".

PENGERJAAN
4. Baca docs/task/konsultan/README.md, lalu kerjakan file task 00 sampai 05 berurutan.
5. (Riwayat) Setelah paket Konsultan selesai, paket BAST dikerjakan dari file task 01 sampai 05. File itu sudah dihapus karena BAST dirombak; spesifikasi BAST yang berlaku sekarang ada di docs/task/bast/README.md.
6. Satu file task = satu commit. Selesaikan file task, jalankan verifikasinya, commit dengan pesan dari tabel di bagian "Commit", baru pindah ke file berikutnya.
7. Centang item yang selesai di file task dan catat hasil kerja di docs/work/ dengan tanggal hari ini. Keduanya ikut di commit file task tersebut.

BATASAN
8. Di file 05 kedua paket, tulis spec E2E-nya saja. JANGAN menjalankan test apa pun (npm run test:e2e, npx playwright, php artisan test, phpunit) sampai saya perintahkan.
9. JANGAN mengubah database: jangan jalankan php artisan migrate (bentuk apa pun), db:seed, atau tinker yang menulis data. Migration dan seeder cukup dibuat sebagai file. Saya yang menjalankannya nanti.
10. Jangan push. Jangan amend, rebase, atau reset commit.
11. Kalau dokumen task bertentangan dengan kode, atau sebuah file task tidak bisa diselesaikan, commit bagian yang sudah jadi dengan akhiran " (sebagian)", lalu berhenti dan tanyakan ke saya. Jangan lanjut ke file berikutnya.

Tutup dengan laporan: daftar commit (hash dan pesan), item yang belum selesai dan alasannya, verifikasi yang sudah dan belum dijalankan, serta daftar perintah database yang harus saya jalankan beserta urutannya.
```

### Menjalankan test (setelah diperintahkan)

```text
Migration dan seeder sudah saya jalankan. Jalankan test E2E untuk paket Konsultan dan BAST. Ikuti bagian "Menjalankan test" di docs/task/konsultan/05-testing-e2e.md dan docs/task/bast/05-testing-e2e.md, termasuk preflight-nya. Jangan jalankan php artisan test atau phpunit. Laporkan jumlah passed, skipped, failed. Perbaiki spec atau kode yang gagal, dan commit perbaikannya dengan pesan "test e2e: perbaikan setelah dijalankan".
```
