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
