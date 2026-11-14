# Task 05 — Testing E2E

**Tujuan:** menutup alur project Konsultan dan kendala project dengan test Playwright. E2E adalah satu-satunya jalur test otomatis di project ini.

**Acuan:** [testing/playwright-strategy.md](../../testing/playwright-strategy.md), [testing/resource-testing-strategy.md](../../testing/resource-testing-strategy.md), [testing/business-flow-strategy.md](../../testing/business-flow-strategy.md), [testing-safety.md](../../testing-safety.md).

> **Bagian 1–3 ditulis sekarang. Bagian 4 (menjalankan test) hanya dikerjakan setelah pemilik project memerintahkan.** Jangan jalankan `npm run test:e2e`, `npx playwright`, `php artisan test`, atau `phpunit` sebelum itu.

## Cara menulis spec tanpa menjalankannya

- Tiru pola file yang sudah ada: `tests/e2e/resources/master-resource.ts` (helper), `tests/e2e/resources/ms-client.spec.ts` (unggah file dan modal), `tests/e2e/flows/quotation-to-so.spec.ts` (alur).
- Label tombol, notifikasi, dan pola UI yang sudah terverifikasi ada di `resource-testing-strategy.md` §0. Pakai label dari sana dan dari kode Filament yang ditulis di task 03.
- Kredensial role ada di `tests/e2e/fixtures/roles.ts`.
- Server E2E memakai SQLite kosong yang diisi `SanitraMasterSeeder`. Data transaksi (quotation, Sales Order) dibuat lewat UI di dalam spec.
- Sebelum klik tombol kirim, tunggu tombolnya aktif (`await expect(button).toBeEnabled()`). Setelah unggah file, tunggu teks "Pengunggahan selesai".
- Karena spec belum dijalankan, tandai di laporan bahwa selector belum terverifikasi.

## 1. Spec yang disesuaikan

- [ ] `tests/e2e/flows/quotation-to-so.spec.ts`: hapus langkah dan assertion DP; Sales Order langsung berstatus Berjalan; tambah kasus threshold sama antartermin ditolak.
- [ ] `tests/e2e/resources/ms-project-workflow.spec.ts`: isi field Detail Pekerjaan saat create.
- [ ] `docs/testing/quotation-to-sales-order.md` dan `docs/testing/business-flow-strategy.md`: perbarui peta status (tanpa Sales Order `draft`, dengan project `blocked`).

## 2. Spec resource — `tests/e2e/resources/trans-project-hd.spec.ts`

- [ ] super_admin: melihat daftar, tombol Buat tersedia.
- [ ] Teknis: melihat daftar, tombol Buat tersedia.
- [ ] Marketing dan Finance: melihat daftar; tidak ada tombol Buat, Ubah Status, Sunting Struktur Tahap, Catat Kendala.
- [ ] Create: pilihan Sales Order hanya berisi yang Berjalan dan belum punya project.
- [ ] Create: tanggal selesai sebelum tanggal mulai ditolak.
- [ ] Setelah create: tahap tersalin dari master workflow lengkap dengan detail pekerjaan, dan progress 0%.

## 3. Spec alur — `tests/e2e/flows/konsultan-project.spec.ts`

### 3.1 Alur utama

- [ ] Marketing membuat quotation Konsultan dengan dua termin (misalnya 40% threshold 20, 60% threshold 100), mengirim, dan menyetujui → Sales Order Berjalan.
- [ ] Teknis membuat project dari Sales Order.
- [ ] Teknis menyunting struktur tahap: tambah satu tahap dan ubah bobot. Total bukan 100 ditolak; total 100 tersimpan.
- [ ] Ubah status satu tahap ke Selesai → progress bertambah sebesar bobotnya; log monitoring bertambah satu baris.
- [ ] Progress mencapai 20% → termin pertama Siap Ditagih.
- [ ] Finance membuat invoice → termin Sudah Ditagih; tahap yang Selesai terkunci; tombol Sunting Struktur Tahap hilang.
- [ ] Finance mencatat dan mengonfirmasi pembayaran → invoice dan termin Lunas.
- [ ] Semua tahap Selesai dan semua termin Lunas → project Selesai dan Sales Order Selesai.

### 3.2 Kendala project

- [ ] Teknis mencatat kendala dengan satu lampiran → project Terkendala; kendala berstatus Terbuka; log monitoring mencatat perubahan status project.
- [ ] Selama Terkendala: tombol Ubah Status dan Sunting Struktur Tahap tidak tersedia.
- [ ] Kendala kedua dicatat saat project masih Terkendala → project tetap Terkendala.
- [ ] Kendala pertama diselesaikan → project masih Terkendala (masih ada satu terbuka).
- [ ] Kendala kedua diselesaikan → project kembali Berjalan dan tombol Ubah Status tersedia lagi.
- [ ] Menyelesaikan kendala tanpa catatan penyelesaian ditolak.
- [ ] Pengguna Teknis yang bukan PIC project tidak melihat tombol Selesaikan. Kasus ini butuh dua akun Teknis; bila seeder hanya punya satu, lewati dengan `test.skip` dan sebutkan di laporan.

### 3.3 Kasus penolakan

- [ ] Status tahap Terkendala tanpa catatan ditolak.
- [ ] Memundurkan status tahap tanpa catatan ditolak.
- [ ] Tahap terkunci: Teknis tidak melihat tombol Ubah Status; super_admin dapat Override dengan alasan, dan log berjenis Override tercatat.
- [ ] Batalkan invoice → termin kembali Siap Ditagih dan kunci tahap terbuka.
- [ ] super_admin menutup Sales Order manual → project Dibatalkan.

Di setiap langkah, assert status entitas terkait, nilai progress, dan efek samping otomatis, bukan hanya status akhir.

## 4. Menjalankan test — MENUNGGU PERINTAH

Preflight (lihat `testing-safety.md` §3.1):

- [ ] `ls bootstrap/cache/config.php` tidak menemukan file. Bila ada, jalankan `php artisan config:clear`.
- [ ] `playwright.config.ts` memakai `workers: 1` dan menjalankan `tests/e2e/start-server.sh` (port 8011, SQLite sementara, `--no-reload`).
- [ ] Jalankan `npm run test:e2e`.
- [ ] Periksa `storage/logs/laravel.log`: tidak ada baris `Connection: mysql` yang berasal dari proses test.

Setelah dijalankan:

- [ ] Perbaiki spec atau kode yang gagal, lalu jalankan ulang sampai dua kali berturut-turut lulus.
- [ ] Catat jumlah passed, skipped, failed di `docs/work/YYYY-MM-DD.md`.
- [ ] Perbarui roadmap di `docs/testing/playwright-strategy.md` §2.3–2.4.

## Selesai bila

Bagian 1–3 tertulis dan `npx tsc --noEmit` lulus. Bagian 4 selesai setelah diperintahkan dan test lulus dua kali berturut-turut tanpa menyentuh database MySQL lokal.
