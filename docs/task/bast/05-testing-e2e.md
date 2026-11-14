# Task 05 — Testing E2E BAST

**Tujuan:** menutup modul BAST dengan test Playwright.

**Acuan:** [testing/playwright-strategy.md](../../testing/playwright-strategy.md), [testing/resource-testing-strategy.md](../../testing/resource-testing-strategy.md), [testing-safety.md](../../testing-safety.md).

> **Bagian 1–2 ditulis sekarang. Bagian 3 (menjalankan test) hanya dikerjakan setelah pemilik project memerintahkan.** Jangan jalankan `npm run test:e2e`, `npx playwright`, `php artisan test`, atau `phpunit` sebelum itu.

Cara menulis spec tanpa menjalankannya sama dengan [konsultan/05-testing-e2e.md](../konsultan/05-testing-e2e.md) bagian "Cara menulis spec tanpa menjalankannya".

Data awal: `BastSeeder` (task 01) menyediakan empat butir dan template `BAST-PEKERJAAN`. Project dibuat lewat UI di dalam spec, dengan langkah yang sama seperti `tests/e2e/flows/konsultan-project.spec.ts`. Bila langkah itu panjang, pindahkan ke helper bersama di `tests/e2e/flows/` dan pakai di kedua spec.

## 1. Spec resource

Pakai helper `tests/e2e/resources/master-resource.ts`.

- [ ] `tests/e2e/resources/ms-bast-item.spec.ts`: super_admin CRUD penuh dengan kode terisi otomatis; Teknis hanya melihat (tanpa tombol Buat, Ubah, Hapus); Marketing dan Finance ditolak (403).
- [ ] `tests/e2e/resources/ms-bast-template.spec.ts`: matriks akses yang sama; create template; tambah butir lewat relation manager; menambah butir yang sama dua kali ditolak.
- [ ] `tests/e2e/resources/trans-bast-hd.spec.ts`: super_admin dan Teknis melihat daftar dan tombol Buat; Marketing dan Finance melihat daftar tanpa tombol Buat.

## 2. Spec alur — `tests/e2e/flows/bast.spec.ts`

### 2.1 Alur utama

- [ ] Siapkan project (quotation → Sales Order → project).
- [ ] Teknis membuat BAST dari project dengan template `BAST-PEKERJAAN` → status Draft; jumlah butir sama dengan butir template; client terisi dari project.
- [ ] Tombol Download PDF belum tersedia saat Draft.
- [ ] Isi jawaban dua dari tiga butir wajib → status tetap Draft.
- [ ] Isi butir wajib ketiga → status Lengkap; tombol Download PDF dan Unggah Dokumen Bertanda Tangan tersedia.
- [ ] Kosongkan lagi satu jawaban wajib → status kembali Draft. Isi kembali → Lengkap.
- [ ] Unggah foto pada butir yang mengizinkan foto → tersimpan.
- [ ] Klik Download PDF → unduhan terjadi (assert event `download` dan nama file berakhiran `.pdf`).
- [ ] Unggah dokumen bertanda tangan → status Ditandatangani; aksi Isi dan tombol Ubah tidak tersedia lagi.

### 2.2 Kasus penolakan dan batas

- [ ] Butir yang tidak mengizinkan foto tidak menampilkan field foto.
- [ ] Template yang dibatasi untuk tipe project lain tidak muncul di pilihan template.
- [ ] Template nonaktif tidak muncul di pilihan template.
- [ ] BAST Draft dapat dihapus; BAST Lengkap tidak menampilkan tombol Hapus.
- [ ] Setelah BAST Ditandatangani, status termin dan status project tidak berubah (B-10).
- [ ] Mengubah teks butir di master setelah BAST dibuat tidak mengubah teks butir di BAST yang sudah ada (B-04).
- [ ] Satu project dapat memiliki dua dokumen BAST (B-11).

## 3. Menjalankan test — MENUNGGU PERINTAH

Preflight (lihat `testing-safety.md` §3.1):

- [ ] `ls bootstrap/cache/config.php` tidak menemukan file. Bila ada, jalankan `php artisan config:clear`.
- [ ] `playwright.config.ts` memakai `workers: 1` dan menjalankan `tests/e2e/start-server.sh`.
- [ ] Jalankan `npm run test:e2e`.
- [ ] Periksa `storage/logs/laravel.log`: tidak ada baris `Connection: mysql` yang berasal dari proses test.

Setelah dijalankan:

- [ ] Perbaiki spec atau kode yang gagal, lalu jalankan ulang sampai dua kali berturut-turut lulus.
- [ ] Catat jumlah passed, skipped, failed di `docs/work/YYYY-MM-DD.md`.
- [ ] Perbarui roadmap di `docs/testing/playwright-strategy.md`.

## Selesai bila

Bagian 1–2 tertulis dan `npx tsc --noEmit` lulus. Bagian 3 selesai setelah diperintahkan dan test lulus dua kali berturut-turut tanpa menyentuh database MySQL lokal.
