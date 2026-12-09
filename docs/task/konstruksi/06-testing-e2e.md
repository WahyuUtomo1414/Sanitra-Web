# Task 06 — Testing E2E

**Tujuan:** menutup alur Konstruksi dengan Playwright. E2E satu-satunya jalur test otomatis.

**Acuan:** [testing/playwright-strategy.md](../../riwayat/testing/playwright-strategy.md), [testing/business-flow-strategy.md](../../riwayat/testing/business-flow-strategy.md), [testing-safety.md](../../testing-safety.md), pola `tests/e2e/flows/konsultan-project.spec.ts` dan `project-helpers.ts`.

> **Bagian 1–4 ditulis lebih dulu. Bagian 5 (menjalankan test) hanya setelah pemilik project memerintahkan.** Jangan pernah menjalankan `php artisan test` atau `phpunit`.

## 1. Persiapan

- [x] `project-helpers.ts`: parameter tipe project (dan skema termin) pada helper pembuat quotation/SO (`approvedOrder(page, { projectType: 'Konstruksi' })`), tanpa mengubah perilaku bawaan Konsultan.
- [x] Helper baru: `checkStage(page, stageName, date?)`, `uncheckStage(page, stageName, reason)`.
- [x] [B][C] ~~Flag di server E2E: `tests/e2e/start-server.sh` perlu `export SANITRA_FEATURE_CONSTRUCTION_PLANNING=true`. Script ini dijaga ketat ([testing-safety.md](../../testing-safety.md) §4.2): **minta izin pemilik project dulu**, tambahkan baris di luar empat guard, lalu verifikasi env benar-benar sampai ke proses server (`ps eww -p <pid>`), karena `artisan serve` pernah membuang env custom. Dengan flag menyala di E2E, spec paket A tetap harus lulus (project Konstruksi lewat planning dulu), jadi spec A memakai helper yang memfinalisasi planning bila flag aktif.~~
  Tidak diperlukan lagi: flag dihapus 21 November 2026, `start-server.sh` tidak perlu diubah. Spec A kini memakai `createConstructionProject()` (planning dari workflow dilengkapi tanggal lalu difinalisasi) karena setiap project Konstruksi lewat planning.

## 2. Spec alur dasar — `tests/e2e/flows/konstruksi-project.spec.ts` [A]

Dijalankan di project browser Teknis; PPIC, Finance, super_admin lewat `rolePage()`.

- [x] Quotation Konstruksi disetujui → SO Berjalan → PPIC buat project → 11 tahap Konstruksi tersalin, progress 0%.
- [x] Teknis: kolom Status dan tombol Ubah Status tidak ada; tombol Centang Selesai ada.
- [x] Centang tahap 1 dengan tanggal bawaan → ikon centang, Tanggal Selesai = hari ini, Dicentang Oleh = Teknis, progress bertambah sebesar bobot, log monitoring bertambah.
- [x] Centang tahap 2 dengan tanggal kemarin → Tanggal Selesai = kemarin. Tanggal besok tidak bisa dipilih.
  Kalender membuka bulan berjalan: bila hari ini tanggal 1, spec memakai tanggal bawaan untuk tahap 2; bila hari ini tanggal terakhir bulan, cek tanggal besok dilewati.
- [x] Batal centang tanpa alasan ditolak; dengan alasan → progress turun, log mencatat alasan.
- [x] Progress mencapai threshold termin → Siap Ditagih → Finance buat invoice → tahap dicentang terkunci, tombol Batal Centang hilang; super_admin Override ke "Belum selesai" dengan alasan → log Override.
- [x] Teknis catat kendala → project Terkendala, tombol Centang hilang → PPIC selesaikan → tombol kembali.
- [x] Semua tahap dicentang + semua termin Lunas → project Selesai, SO Selesai.

## 3. Spec planning — `tests/e2e/flows/konstruksi-planning.spec.ts` [B]

> Termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

- [x] Project Konstruksi baru → redirect ke halaman Planning; status Draft, 11 baris dari workflow, tanpa tahap pelaksanaan di halaman project.
- [x] Tombol Finalisasi tidak ada selama daftar masalah berisi "belum punya tanggal".
- [x] Ubah bobot sehingga total 95 → simpan berhasil, daftar masalah menyebut total bobot.
- [x] Tanggal di luar periode project tidak bisa dipilih (DatePicker dibatasi); bila dipaksa lewat isi manual, service menolak.
  Spec hanya memeriksa hari di luar periode berkelas `fi-disabled`; isi manual tidak bisa dipicu dari UI (input DatePicker readonly), jadi penolakan service tidak dicakup E2E.
- [x] Lengkapi tanggal dan bobot 100 → Finalisasi → konfirmasi → kembali ke View Project dengan 11 tahap pelaksanaan bertanggal rencana; halaman Planning read-only, badge Final.
- [x] Sunting Struktur Tahap dan Atur Urutan tidak tersedia untuk project ini.
- [x] Marketing dan Finance dapat membuka halaman Planning tetapi tanpa tombol Simpan dan Finalisasi; Teknis idem.

## 4. Spec Kurva S — `tests/e2e/flows/konstruksi-s-curve.spec.ts` [C]

> Termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.

Gunakan tanggal di masa lalu agar hasil deterministik (tidak bergantung hari test dijalankan).

- [x] Project dengan periode 4 minggu yang sudah lewat seluruhnya; planning dua tahap sesuai contoh [bisnis-type/konstruksi.md §4](../../riwayat/bisnis-type/konstruksi.md) (tahap lain dihapus dari planning, bobot 40 dan 60).
- [x] Centang tahap A dengan tanggal di minggu ke-2.
- [x] Halaman Kurva S: karena project masih berjalan, rentang diperpanjang sampai minggu hari ini (keputusan bawaan pertanyaan terbuka no. 3); assert hanya M1–M4. Tabel M1–M4 rencana kumulatif `20,00 / 60,00 / 80,00 / 100,00`; realisasi `0,00 / 40,00 / 40,00 / 40,00`; deviasi M2 `−20,00`.
- [x] Grafik ter-render (canvas terlihat). Isi grafik tidak di-assert.
- [x] Unduh PDF → event download terjadi, nama file `Kurva-S-PRO-...pdf`, ukuran > 0.
- [x] Project tanpa planning final: tombol Kurva S tidak ada, URL langsung 403.

Catatan 06b (21 November 2026): spec `konstruksi-planning.spec.ts` dan `konstruksi-s-curve.spec.ts` beserta helper `planning-helpers.ts` (`chooseFullDate` memilih bulan dan tahun lewat select bulan dan input tahun kalender Filament) ditulis, **belum dijalankan**, selector belum diverifikasi di browser. Setelah flag dihapus, kedua spec tidak lagi memakai `test.skip` berdasarkan env, dan spec paket A sudah disesuaikan (lihat §1).

## 5. Menjalankan test — selesai 22 November 2026

- [x] Preflight [testing-safety.md](../../testing-safety.md) §3.1 (config cache, guard `start-server.sh`, port 8011).
- [x] `npm run test:e2e`; jalankan ulang sampai dua kali berturut-turut lulus.
- [x] Cek `storage/logs/laravel.log` tidak memuat `Connection: mysql` dari proses test.
- [x] Catat hasil di `docs/work/YYYY-MM-DD.md` dan perbarui tabel status di `docs/testing/playwright-strategy.md`.

## Selesai bila

Spec 2–4 tertulis dan `npx tsc --noEmit` lulus; bagian 5 selesai setelah diperintahkan dan lulus dua kali berturut-turut tanpa menyentuh MySQL lokal.
