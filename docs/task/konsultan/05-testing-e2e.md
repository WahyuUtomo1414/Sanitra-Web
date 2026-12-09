# Task 05 — Testing E2E

**Tujuan:** menutup alur project Konsultan dan kendala project dengan test Playwright. E2E adalah satu-satunya jalur test otomatis di project ini.

**Acuan:** [testing/playwright-strategy.md](../../riwayat/testing/playwright-strategy.md), [testing/resource-testing-strategy.md](../../riwayat/testing/resource-testing-strategy.md), [testing/business-flow-strategy.md](../../riwayat/testing/business-flow-strategy.md), [testing-safety.md](../../testing-safety.md).

> **Status per 21 November 2026:** bagian 1–3 sudah ditulis, bagian 4 belum pernah dijalankan, jadi selector di spec Konsultan dan `quotation-to-so` belum terverifikasi. Bagian 4 hanya dikerjakan setelah pemilik project memerintahkan. Jangan pernah menjalankan `php artisan test` atau `phpunit`.
>
> **Pembaruan role (15 November 2026):** alur project di spec dijalankan dengan akun **PPIC** (buat project, sunting struktur tahap, selesaikan kendala). Teknis hanya Ubah Status tahap dan Catat Kendala. Penyebutan "Teknis membuat project" di §2 dan §3.1 adalah teks awal sebelum role PPIC ada.

## Cara menulis spec tanpa menjalankannya

- Tiru pola file yang sudah ada: `tests/e2e/resources/master-resource.ts` (helper), `tests/e2e/resources/ms-client.spec.ts` (unggah file dan modal), `tests/e2e/flows/quotation-to-so.spec.ts` (alur).
- Label tombol, notifikasi, dan pola UI yang sudah terverifikasi ada di `resource-testing-strategy.md` §0. Pakai label dari sana dan dari kode Filament yang ditulis di task 03.
- Kredensial role ada di `tests/e2e/fixtures/roles.ts`.
- Server E2E memakai SQLite kosong yang diisi `SanitraMasterSeeder`. Data transaksi (quotation, Sales Order) dibuat lewat UI di dalam spec.
- Sebelum klik tombol kirim, tunggu tombolnya aktif (`await expect(button).toBeEnabled()`). Setelah unggah file, tunggu teks "Pengunggahan selesai".
- Karena spec belum dijalankan, tandai di laporan bahwa selector belum terverifikasi.

## 1. Spec yang disesuaikan

- [x] `tests/e2e/flows/quotation-to-so.spec.ts`: hapus langkah dan assertion DP; Sales Order langsung berstatus Berjalan; tambah kasus threshold sama antartermin ditolak.
- [x] `tests/e2e/resources/ms-project-workflow.spec.ts`: isi field Detail Pekerjaan saat create.
- [x] `docs/testing/quotation-to-sales-order.md` dan `docs/testing/business-flow-strategy.md`: perbarui peta status (tanpa Sales Order `draft`, dengan project `blocked`).

## 2. Spec resource — `tests/e2e/resources/trans-project-hd.spec.ts`

- [x] super_admin: melihat daftar, tombol Buat tersedia.
- [x] PPIC: melihat daftar, tombol Buat tersedia. (Teks awal menyebut Teknis; Teknis sekarang tidak punya tombol Buat.)
- [x] Marketing dan Finance: melihat daftar; tidak ada tombol Buat, Ubah Status, Sunting Struktur Tahap, Catat Kendala.
- [x] Create: pilihan Sales Order hanya berisi yang Berjalan dan belum punya project.
- [x] Create: tanggal selesai sebelum tanggal mulai ditolak.
- [x] Setelah create: tahap tersalin dari master workflow lengkap dengan detail pekerjaan, dan progress 0%.

## 3. Spec alur — `tests/e2e/flows/konsultan-project.spec.ts`

### 3.1 Alur utama

- [x] Marketing membuat quotation Konsultan dengan dua termin (misalnya 40% threshold 20, 60% threshold 100), mengirim, dan menyetujui → Sales Order Berjalan.
- [x] PPIC membuat project dari Sales Order.
- [x] PPIC menyunting struktur tahap: tambah satu tahap dan ubah bobot. Total bukan 100 ditolak; total 100 tersimpan. Pesan penolakan dari service muncul sebagai notifikasi di halaman, bukan di dalam modal.
- [x] Ubah status satu tahap ke Selesai → progress bertambah sebesar bobotnya; log monitoring bertambah satu baris.
- [x] Progress mencapai 20% → termin pertama Siap Ditagih.
- [x] Finance membuat invoice → termin Sudah Ditagih; tahap yang Selesai terkunci; tombol Sunting Struktur Tahap hilang.
- [x] Finance mencatat dan mengonfirmasi pembayaran → invoice dan termin Lunas.
- [x] Semua tahap Selesai dan semua termin Lunas → project Selesai dan Sales Order Selesai.

### 3.2 Kendala project

- [x] Teknis mencatat kendala dengan satu lampiran → project Terkendala; kendala berstatus Terbuka; log monitoring mencatat perubahan status project.
- [x] Selama Terkendala: tombol Ubah Status dan Sunting Struktur Tahap tidak tersedia.
- [x] Kendala kedua dicatat saat project masih Terkendala → project tetap Terkendala.
- [x] Kendala pertama diselesaikan → project masih Terkendala (masih ada satu terbuka).
- [x] Kendala kedua diselesaikan → project kembali Berjalan dan tombol Ubah Status tersedia lagi.
- [x] Menyelesaikan kendala tanpa catatan penyelesaian ditolak.
- [x] Teknis tidak melihat tombol Selesaikan, Buat Project, dan Sunting Struktur Tahap, tetapi dapat Ubah Status dan Catat Kendala. Alur project di spec dijalankan dengan akun PPIC.

### 3.3 Kasus penolakan

- [x] Status tahap Terkendala tanpa catatan ditolak.
- [x] Memundurkan status tahap tanpa catatan ditolak.
- [x] Tahap terkunci: Teknis tidak melihat tombol Ubah Status; super_admin dapat Override dengan alasan, dan log berjenis Override tercatat.
- [x] Batalkan invoice → termin kembali Siap Ditagih dan kunci tahap terbuka.
- [x] super_admin menutup Sales Order manual → project Dibatalkan.

Di setiap langkah, assert status entitas terkait, nilai progress, dan efek samping otomatis, bukan hanya status akhir.

## 4. Menjalankan test — selesai 22 November 2026

Preflight (lihat `testing-safety.md` §3.1):

- [x] `ls bootstrap/cache/config.php` tidak menemukan file. Bila ada, jalankan `php artisan config:clear`.
  Hasil 22 November: `konsultan-project.spec.ts` 4/4 lulus tanpa perubahan spec; run penuh 84 passed / 90 skipped / 0 failed dua kali berturut-turut.
- [x] `playwright.config.ts` memakai `workers: 1` dan menjalankan `tests/e2e/start-server.sh` (port 8011, SQLite sementara, `--no-reload`).
- [x] Jalankan `npm run test:e2e`.
- [x] Periksa `storage/logs/laravel.log`: tidak ada baris `Connection: mysql` yang berasal dari proses test.

Setelah dijalankan:

- [x] Perbaiki spec atau kode yang gagal, lalu jalankan ulang sampai dua kali berturut-turut lulus.
- [x] Catat jumlah passed, skipped, failed di `docs/work/YYYY-MM-DD.md`.
- [x] Perbarui roadmap di `docs/testing/playwright-strategy.md` §2.3–2.4.

## Selesai bila

Bagian 1–3 tertulis dan `npx tsc --noEmit` lulus. Bagian 4 selesai setelah diperintahkan dan test lulus dua kali berturut-turut tanpa menyentuh database MySQL lokal.
