# 10 — Testing E2E

> Hanya Playwright di `tests/e2e`. Jangan membuat test PHPUnit dan jangan menjalankan `php artisan test`. Jalankan E2E hanya bila pemilik project meminta, dengan preflight di [testing-safety.md](../../testing-safety.md) §3.1 (`config:clear` bila `bootstrap/cache/config.php` ada; server SQLite `tests/e2e/start-server.sh`, port 8011).

Acuan: README §6, semua keputusan P1–P8.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `tests/e2e/flows/portal-client/` (baru) | Spec portal |
| `tests/e2e/flows/helpers/portal-helpers.ts` (baru) | Buat akun portal, login portal |
| `tests/e2e/fixtures/roles.ts`, `tests/e2e/auth.setup.ts` | Akun portal untuk storageState (bila dipakai) |
| `playwright.config.ts` | Project `chromium-portal` (desktop) dan uji 375×812; WebKit bila sudah terpasang |
| Seeder E2E | Dua klien: A (project Konsultan, Konstruksi dengan planning Final, Support Service, BAST Signed+Draft), B (project sendiri), C (tanpa SO Open/project) |

## 1. Akun portal (`akun-portal.spec.ts`)

- [ ] Marketing membuat akun untuk klien A → sukses, tampil di tab Akun Portal.
- [ ] Marketing membuat akun untuk klien C → ditolak dengan pesan P5.
- [ ] PPIC boleh; Finance dan Teknis tidak melihat tab (pembanding).
- [ ] Reset password lalu login dengan password baru.

## 2. Alur portal (`alur-portal.spec.ts`)

- [ ] Akun klien A login di `/portal`, beranda menampilkan project Konsultan dan Konstruksi (termasuk yang Selesai), tanpa Support Service.
- [ ] Buka detail Konsultan: tahap tampil, tanpa kendala/log/data keuangan.
- [ ] Buka detail Konstruksi: Gantt dan Kurva S tampil, PDF Kurva S terunduh.
- [ ] Unduh BAST Signed; BAST Draft tidak tampil.
- [ ] Ganti nama dan password di Profil, login ulang.
- [ ] Viewport 375×812: beranda dan Gantt bisa dipakai (Gantt bisa digeser).

## 3. Keamanan (`keamanan-portal.spec.ts`)

- [ ] Akun portal membuka `/dashboard` → ditolak.
- [ ] Akun portal membuka URL project klien B dan project Support Service klien A → 404; juga URL unduh PDF Kurva S project klien B.
- [ ] Marketing menonaktifkan akun saat sesi portal masih terbuka → request berikutnya ditolak.
- [ ] Akun internal (Marketing dan Super Admin) membuka `/portal` → ditolak.

## 4. Regresi

- [ ] Run penuh `npm run test:e2e` hijau; spec `flows/umum/keamanan.spec.ts` dan alur internal lain tidak terdampak perubahan `canAccessPanel`.
- [ ] Catat hasil di `docs/status.md` dan catatan kerja harian.

## Hasil (15 Desember 2026)

Dijalankan atas permintaan pemilik project, setelah `main` (perapian migration 66→37, 220e3a0) di-merge ke branch ini. Preflight: `bootstrap/cache/config.php` tidak ada, port 8011 kosong, server SQLite sementara lewat `tests/e2e/start-server.sh`. Migration portal `2026_12_15_003228_add_client_portal_columns_to_users_table` jalan di atas set migration baru.

**Data uji.** `database/seeders/E2ePortalClientSeeder.php`, dipanggil `start-server.sh`: project Konstruksi demo PT Bintang Toedjoe (dari `DemoKonstruksiSeeder`, planning Final, terlambat), BAST I Ditandatangani, BAST II Draft, dan akun `portal.klien@example.test`. Seeder mengisi tarif PPN sendiri karena server E2E tidak mengisi `SANITRA_VAT_RATE`. Project Konsultan dan akun lain dibuat lewat UI di dalam test. Klien tanpa SO/project: PT Panca Permata Pejaten.

**Spec.** Satu file `tests/e2e/flows/portal-client/portal-client.spec.ts` (bukan tiga file seperti rencana) dan helper `flows/helpers/portal-helpers.ts`. Berjalan di project `chromium-marketing`; tidak perlu project `chromium-portal` atau storageState baru karena akun portal login di dalam test.

| Test | Isi |
| --- | --- |
| akun portal | Klien tanpa SO ditolak dengan pesan P5; tab Akun Portal tampil untuk PPIC, tidak untuk Finance dan Teknis |
| reset password | Marketing mereset, password lama ditolak, password baru masuk |
| Konsultan | Akun baru melihat project Konsultan kliennya beserta tahap, tanpa Gantt dan tanpa data internal; project klien lain tidak tampil |
| Konstruksi | Kartu Terlambat, daftar project, Ringkasan Kurva S, Gantt tanpa legenda kendala, grafik, hanya BAST Ditandatangani yang tampil dan terunduh, PDF Kurva S terunduh |
| keamanan | `/dashboard` 403; project Support Service klien lain dan id tidak ada 404; Marketing dan Super Admin membuka `/portal` 403; nonaktif saat sesi terbuka → 403 |
| profil | Email terkunci, ganti nama dan password, login ulang dengan password baru |
| layar 375×812 | Kartu muat di layar, Gantt digeser di dalam wadahnya, halaman tidak melebar |

**Hasil run.** Spec portal: 7/7 lulus. Run penuh `npx playwright test`: 156 lulus, 0 gagal di semua project Chromium. Sembilan test `webkit-super-admin` gagal sebelum mulai karena browser WebKit belum terpasang di laptop (`npx playwright install webkit` belum dijalankan), bukan karena kode.

**Temuan selama penulisan test** (semua di test, bukan di aplikasi):

- `browser.newContext()` di test runner mewarisi storageState project, jadi halaman "tamu" ternyata sudah login sebagai Marketing dan mendapat 403 di `/portal`. `guestPage()` kini menulis storageState kosong.
- Nama tombol `Aktifkan` cocok sebagai potongan `Nonaktifkan`; locator memakai `exact: true`.

**Belum tercakup:** project Selesai dan project Support Service milik klien yang sama di beranda (data E2E belum punya kombinasi ini; logika scope sudah dicek manual di task 02), URL unduh PDF Kurva S project klien lain (action ada di halaman Lihat yang sudah 404), WebKit.
