# E2E Testing Strategy — Playwright

> **Arsip, bukan acuan.** Digantikan [testing-e2e.md](../../panduan/testing-e2e.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status per 22 November 2026**

| Area | Spec | Hasil terakhir |
| --- | --- | --- |
| Infra (§2.1) | `auth.setup.ts`, `smoke.spec.ts`, `start-server.sh` | Terverifikasi |
| Resource master (§2.2) | 10 file `resources/ms-*.spec.ts` | 60 passed / 36 skipped / 0 failed (6 Nov, 2x run) |
| Resource transaksi (§2.3) | `resources/trans-project-hd.spec.ts` | Lulus (22 Nov, 2x run penuh) |
| Daftar transaksi, smoke (§2.3) | `resources/transaksi-smoke.spec.ts` (2 test) | Lulus (22 Nov, 2x berturut-turut) |
| Template Termin (§2.2) | `resources/ms-term.spec.ts` (CRUD master + 3 test) | Lulus (24 Nov, 14 passed / 12 skipped) |
| Support Service (§2.4) | `flows/support-service/alur.spec.ts` (2 test), `resources/ms-service-checklist.spec.ts` (master + data awal) | Lulus (24 Nov, 2x berturut-turut) |
| Flow Quotation → SO (§2.4) | `flows/umum/quotation-to-so.spec.ts` | Versi tanpa DP lulus (22 Nov, 2x run penuh) |
| Flow Konsultan (§2.4) | `flows/konsultan/alur-project.spec.ts` (4 test), `bast.spec.ts` (2) | Lulus (22 Nov, 2x run penuh) |
| Flow Konsultan, kasus tambahan (§2.4) | `flows/konsultan/alur-positif.spec.ts` (2), `alur-negatif.spec.ts` (5), `akses-role.spec.ts` (1), `bast-negatif.spec.ts` (6) | Lulus (22 Nov, run pertama dan run penuh) |
| Flow Konstruksi (§2.4) | `flows/konstruksi/alur-project.spec.ts` (4 test), `planning.spec.ts` (4), `kurva-s.spec.ts` (3), `bast.spec.ts` (1) | Lulus (22 Nov, 2x run penuh) |

Run penuh setelah `konsultan/bast-negatif.spec.ts` ditambahkan dan bug tombol Ubah di daftar BAST diperbaiki (22 November): **104 passed, 150 skipped, 0 failed** (13,3 menit). Folder Konsultan saja: 26 passed (20 test + 6 setup), 0 failed (6,4 menit). Spec preset jatuh tempo yang sebelumnya flaky ikut hijau.

Run penuh setelah spec dipecah per tipe project dan 8 test Konsultan ditambahkan (22 November): 97 passed, 132 skipped, 1 failed (14,1 menit). Yang gagal hanya `umum/invoice-due-date-presets.spec.ts` (timeout; panel relation manager tertahan "Loading..."), yang lulus saat dijalankan sendiri (29 detik): flaky di run penuh, bukan akibat pemindahan folder. Delapan test Konsultan baru lulus di run tersendiri dan di run penuh. Spec preset lalu distabilkan: menunggu tombol Ubah Status tahap (muat ulang sekali bila panel tertahan) dan termin Siap Ditagih sebelum Finance membuka Buat Invoice; lulus 3x berturut-turut (`--repeat-each=3`). Di run yang sama `konsultan/alur-positif.spec.ts` (ditambah cek modal Detail Tahap) lulus 3x.

Run penuh `npm run test:e2e` 22 November (setelah 5 test celah Konstruksi ditambahkan): 89 passed, 105 skipped, 0 failed (run penuh setelah perapian helper periode; satu run sebelumnya juga hijau). Sebelumnya 84 passed / 90 skipped. Skipped = test yang dibatasi ke satu project browser (mis. `chromium-teknis`) saat berjalan di project role lain.

**E2E adalah satu-satunya jalur testing otomatis di proyek ini.** Keputusan dibuat 8 November 2026; seluruh file PHPUnit (`tests/Feature`, `tests/Unit`, `tests/TestCase.php`, `phpunit.xml`) dihapus 15 November 2026. Lihat bagian kebijakan di bawah dan [`../testing-safety.md`](../../testing-safety.md) §1.2.

## Kebijakan: E2E adalah satu-satunya jalur testing otomatis

**Keputusan pengguna (8 November 2026): proyek ini tidak memakai unit test maupun feature test. Seluruh testing otomatis lewat E2E Playwright.** Alasan dan konsekuensi lengkapnya ada di [`../testing-safety.md`](../../testing-safety.md) §1.2 — baca itu dulu sebelum menambah test apa pun.

Ringkasnya untuk dokumen ini:

- Folder `tests/Feature/` dan `tests/Unit/` sudah tidak ada. Jangan membuatnya lagi, dan jangan menawarkan test PHPUnit sebagai alternatif ketika sebuah aturan bisnis terasa lebih pas diuji di level service. Pindahkan ke `flows/` atau catat sebagai tidak tercakup.
- Karena E2E kini satu-satunya jaring, **cakupan `flows/` jadi tanggung jawab tunggal** untuk seluruh aturan bisnis BR-01 s/d BR-17 yang bisa dijangkau UI.
- Satu aturan memang tidak terjangkau: **BR-02** (nilai termin dikunci) tidak bisa diuji dari browser karena quotation `Disetujui` read-only. Diterima sebagai gap — jangan dibuat test yang kelihatan menutupinya padahal hanya membandingkan nilai statis.
- Beban keamanan pindah sepenuhnya ke `tests/e2e/start-server.sh`. Guard di sana bukan setup biasa — lihat `../testing-safety.md` §4.2.

Dokumen ini adalah index. Detail tiap strategi ada di file terpisah:

- [`resource-testing-strategy.md`](resource-testing-strategy.md) — strategi testing per halaman resource (master & transaksi).
- [`business-flow-strategy.md`](business-flow-strategy.md) — strategi testing per alur bisnis (quotation → SO → invoice → payment).

## 0. Environment: Lokal vs Staging

**Keputusan: lokal sebagai target utama.** Project ini jalan di shared hosting (tanpa queue worker, semua proses sync — lihat memory `project_hosting`), dan saat ini belum ada environment staging terpisah. Alasan pakai lokal:

- Iterasi cepat — tidak bergantung network/deploy.
- Kontrol penuh atas state database (seed/reset kapan saja) tanpa resiko mengganggu data orang lain.
- Shared hosting rawan kalau dipakai untuk run test otomatis berulang (resource terbatas, tidak ada isolasi proses).

Staging (kalau nanti ada) dipakai sebagai **smoke test tambahan sebelum deploy**, bukan tempat development test. Konfigurasi saat ini sengaja mengunci suite mutasi data ke server E2E lokal pada `http://127.0.0.1:8011`; smoke test staging perlu konfigurasi terpisah yang hanya membaca data.

**⚠️ Peringatan penting:** Playwright menjalankan browser sungguhan terhadap server Laravel. Karena itu `webServer` membuat server `APP_ENV=testing` dan database SQLite sementara sendiri (lihat `docs/testing-safety.md`). Artinya:

- Jangan mengubah `baseURL` ke server aplikasi biasa atau staging untuk suite yang membuat, mengubah, dan menghapus data.
- **⚠️ KOREKSI (6 November 2026):** dokumen ini sebelumnya menyatakan "insiden MySQL terhapus itu soal PHPUnit/`migrate:fresh`; server E2E terpisah mencegah Playwright menyentuh MySQL aplikasi". **Pernyataan itu salah dan sudah terbantah di lapangan.** Akar masalah insiden 11 Oktober adalah `bootstrap/cache/config.php`, bukan PHPUnit — dan akar yang sama kambuh di E2E pada 6 November: request HTTP dari browser benar-benar menulis ke MySQL `sanitra` asli, record `E2E%` sempat terbentuk di sana (lihat insiden di §2.1 bawah dan `docs/testing-safety.md` §1.1). Yang mencegah Playwright menyentuh MySQL **bukan** fakta bahwa ia "E2E", melainkan 4 guard eksplisit di `tests/e2e/start-server.sh` (`docs/testing-safety.md` §4.2). Jangan pernah mengandalkan "ini kan E2E, jadi aman".

## 1. Stack & Flow Testing

- **Library:** `@playwright/test` (TypeScript).
- **Browser:** default pakai Chromium bawaan Playwright (`npx playwright install`). Kalau butuh Chrome asli (bukan Chromium), pakai `channel: 'chrome'` di config + `npx playwright install chrome`.
- **Struktur folder (kondisi 22 November 2026):**

  ```text
  playwright.config.ts          # di root project
  tests/e2e/
    auth.setup.ts               # login serial semua role, simpan storageState
    smoke.spec.ts
    start-server.sh             # server E2E terisolasi (port 8011, SQLite sementara)
    fixtures/
      roles.ts                  # kredensial 6 role
    resources/
      master-resource.ts        # helper generik spec master
      ms-*.spec.ts              # 10 resource master
      trans-project-hd.spec.ts
      transaksi-smoke.spec.ts   # daftar transaksi: akses role, cari, filter status, Unduh Excel
      ms-term.spec.ts  # Template Termin: CRUD, validasi skema, Pakai Template di quotation
      ms-service-checklist.spec.ts  # Daftar Pekerjaan IPAL (Support Service)
    flows/                      # dikelompokkan per tipe project sejak 22 November 2026
      helpers/
        quotation-helpers.ts
        project-helpers.ts      # termasuk rolePage()
        konsultan-helpers.ts    # updateStage, createInvoice (satu/banyak termin), recordPayment, confirmPayment
        planning-helpers.ts     # chooseFullDate, createPlanningProject, createConstructionProject
      umum/                     # alur penjualan yang dipakai semua tipe
        quotation-to-so.spec.ts
        invoice-due-date-presets.spec.ts
      konsultan/
        alur-project.spec.ts
        alur-positif.spec.ts
        alur-negatif.spec.ts
        akses-role.spec.ts
        bast.spec.ts
        bast-negatif.spec.ts
      konstruksi/
        alur-project.spec.ts
        planning.spec.ts
        kurva-s.spec.ts
        bast.spec.ts
      support-service/
        alur.spec.ts            # kontrak, tagih di awal, LKH operator (mobile), verifikasi, laporan, hold; akses role
  ```

- **Auth:** Filament panel butuh login per role (enum `App\Enums\RoleName`: super_admin, Admin, Marketing, Finance, Teknis, PPIC). `auth.setup.ts` login **keenam role** secara serial dan menyimpan `storageState` masing-masing. `playwright.config.ts` hanya punya **4 project browser** (super-admin, marketing, finance, teknis); role Admin dan PPIC dipakai di dalam test lewat `rolePage(browser, 'ppic')` dari `flows/helpers/project-helpers.ts`. User test diambil dari `UserSeeder`.
- **Data:** `start-server.sh` menjalankan `SanitraMasterSeeder` (termasuk role dan user) pada SQLite sementara sebelum suite. Test transaksi idealnya self-contained (buat data sendiri di dalam test / `beforeEach`), bukan bergantung urutan test lain.
- **CI:** belum relevan sekarang (belum ada CI pipeline disebut di docs) — jalankan manual dulu lewat `npx playwright test`.

## 2. Roadmap Implementasi

### 2.1 Setup infra — ✅ selesai

- `@playwright/test` ter-install sebagai devDependency, Chromium ter-download (`npx playwright install chromium`).
- `playwright.config.ts` di root project: `testDir: ./tests/e2e`, `baseURL` tetap `http://127.0.0.1:8011`, reporter HTML. `webServer` menjalankan `tests/e2e/start-server.sh` yang membuat database SQLite sementara, memastikan `APP_ENV=testing` dan koneksi SQLite, lalu migrate, seed, dan menjalankan server E2E. `reuseExistingServer: false` mencegah suite menumpang server lain di port itu.
- Project `setup` (`tests/e2e/auth.setup.ts`) login ke `/dashboard/login` untuk semua role di `fixtures/roles.ts`: semula 4 (`super@gmail.com`, `marketing@gmail.com`, `finance@gmail.com`, `teknis@gmail.com`), sejak 15 November ditambah `admin@gmail.com` dan `ppic@gmail.com` — password sesuai `database/seeders/UserSeeder.php`. `storageState` disimpan ke `playwright/.auth/<role>.json`.
- 4 project test terpisah (`chromium-super-admin`, `chromium-marketing`, `chromium-finance`, `chromium-teknis`), masing-masing `dependencies: ['setup']` dan pakai `storageState` role terkait — jadi test apapun yang ditulis di `tests/e2e/resources/` atau `tests/e2e/flows/` otomatis jalan 4x (satu per role) kecuali di-filter.
- Kredensial role: `tests/e2e/fixtures/roles.ts` (single source of truth, dipakai `auth.setup.ts`).
- Smoke test `tests/e2e/smoke.spec.ts` — verifikasi semua role berhasil login & reach `/dashboard` tanpa ke-redirect balik ke login. **8/8 test passed** saat verifikasi (4 auth setup + 4 smoke run per role).
- `package.json` scripts: `npm run test:e2e`, `test:e2e:ui` (mode UI interaktif), `test:e2e:report` (buka HTML report terakhir).
- `.gitignore` ditambah `/playwright/.auth/`, `/playwright-report/`, `/test-results/`, `/blob-report/`.
- `typescript` + `@types/node` (devDependency) dan `tsconfig.json` ditambahkan supaya editor bisa type-check file `.ts` di `tests/e2e/` dan `playwright.config.ts` — tanpa ini editor menampilkan error merah palsu (bukan error Playwright beneran) karena tidak ada TypeScript compiler di project.
- `tests/e2e/start-server.sh` — server E2E terisolasi (SQLite temp file, port 8011) yang dijalankan `webServer` config, lengkap dengan perbaikan dari insiden 6 November di bawah (4 bug utama, ditambah dua penyesuaian pendukung `APP_LOCALE` dan `CACHE_STORE`): `rm -f bootstrap/cache/config.php` (cegah config cache basi bikin nulis ke MySQL asli), `APP_LOCALE=id` eksplisit, `shield:generate` sebelum seed (biar permission super_admin lengkap), `--no-reload` di `php artisan serve` (tanpa ini SEMUA env var custom di-strip diam-diam oleh Laravel), `CACHE_STORE=array` (bukan `file`, biar rate limiter tidak numpuk ke disk yang dipakai bersama app asli), dan `config/filesystems.php` disk `tmp-for-tests` (fix upload file gagal 500 saat `APP_ENV=testing`).

**Gotcha ditemukan saat verifikasi (general, auth):**

- Label form Filament login ini **Bahasa Indonesia** ("Alamat email", "Kata sandi", tombol "Masuk"), bukan default Filament Inggris — karena `App\Filament\Pages\Auth\Login` custom (cek `app/Filament/Pages/Auth/Login.php` kalau ada perubahan copy). Locator `getByLabel('Kata sandi')` juga ambigu (strict mode violation) karena tombol "Tampilkan/Sembunyikan kata sandi" match label yang sama — harus pakai `getByRole('textbox', { name: 'Kata sandi' })`.
- **Rate limit login Filament kena saat 4 role login paralel** ("Terlalu banyak permintaan... coba lagi dalam X detik"). `fullyParallel: true` di config bikin `auth.setup.ts` nembak 4 login nyaris bersamaan, trigger rate limiter bawaan Filament. Fix: `setup.describe.configure({ mode: 'serial' })` di `auth.setup.ts` supaya ke-4 login jalan berurutan, bukan paralel.
- **Rate limiter login itu keras: maksimal 5 percobaan per 60 detik per IP, BUKAN per akun.** Catatan 21 November: setup sekarang login 6 role, melebihi angka 5 itu, tetapi run BAST 18 dan 21 November tetap lulus (server E2E memakai `CACHE_STORE=array`). Bila pesan "Terlalu banyak permintaan" muncul lagi, mulai diagnosis dari sini. Uraian awal: (`vendor/danharrin/livewire-rate-limiting`, dipakai `Filament\Auth\Pages\Login::authenticate()` via `$this->rateLimit(5)`, key = `sha1("App\Filament\Pages\Auth\Login|authenticate|<ip>")`). Satu kali `npm run test:e2e` sudah memakai 4 dari 5 slot (4 login role). **Dua kali run berturut-turut dalam &lt;60 detik akan kena limit di percobaan login ke-5.** Kalau ini terjadi, bukan bug — tunggu ~60 detik, atau clear manual:
  ```bash
  php artisan tinker --execute='
  foreach (["127.0.0.1", "::1"] as $ip) {
      \Illuminate\Support\Facades\RateLimiter::clear("livewire-rate-limiter:" . sha1("App\\Filament\\Pages\\Auth\\Login|authenticate|" . $ip));
  }
  '
  ```
- **`workers: 1` wajib, bahkan untuk run lokal (bukan cuma CI).** Sempat dicoba `workers: 2` — berhasil di sebagian besar run tapi tetap flaky sesekali (notifikasi toast Livewire hilang/duplikat saat 2 browser context menembak server dev lokal yang sama secara bersamaan). Diverifikasi: `workers: 1` konsisten hijau, `workers: 2` kadang gagal di assertion notifikasi meski `expect.timeout` sudah dinaikkan ke 10 detik. Server dev lokal (`php artisan serve`/Herd) tidak didesain untuk concurrent load testing — trade-off kecepatan demi keandalan. Kalau nanti pindah ke CI dengan environment lebih kuat, boleh dicoba naikkan lagi, tapi uji dulu stabilitasnya sebelum percaya hasilnya.

**🚨 Insiden besar 6 November 2026 — server "isolated" ternyata nulis ke MySQL asli, lalu rangkaian root-cause lain.** Ditemukan user melaporkan "banyak yang merah" saat testing manual. Investigasi menemukan **4 bug tersembunyi bertumpuk** di `tests/e2e/start-server.sh`, semuanya sudah di-fix dan dikonfirmasi (lihat §2.1 "4 bug tersembunyi" di atas untuk daftar lengkap):

1. `bootstrap/cache/config.php` basi bikin `migrate`/insert nembus ke MySQL `sanitra` lokal asli (bukan SQLite terisolasi) — **data sampah sempat kebentuk di MySQL asli**, sudah dibersihkan manual (`MsUnit`, `MsItemCategory`, `MsItem`, `MsClient` + relasinya, `MsCompany`, `MsEmployee`, `MsBankAccount`, `MsProjectType`, `MsProjectWorkflow` — semua record `name LIKE 'E2E%'` atau `'Probe%'`).
2. `php artisan serve` **tanpa** `--no-reload` cuma meneruskan allowlist env var (`APP_ENV`, `PATH`, dst) ke proses yang benar-benar handle HTTP request — SEMUA `export` custom di script (`DB_CONNECTION`, `DB_DATABASE`, `APP_LOCALE`, dll) di-strip diam-diam, server beneran jalan pakai `.env.testing` fallback (`DB_DATABASE=:memory:`, locale default `en`) — BUKAN DB yang sudah di-migrate+seed.
3. `RoleSeeder` cuma sync `super_admin` ke permission yang **sudah ada sebagai row** di DB — permission seperti `Create:MsBankAccount` baru ada setelah `shield:generate` pernah dijalankan; di app asli itu historical fact, di SQLite fresh belum pernah terjadi → super_admin kelihatan "tidak berhak create" padahal seharusnya full access.
4. Livewire hardcode disk `tmp-for-tests` untuk upload file setiap kali `app()->runningUnitTests()` true (dipicu `APP_ENV=testing`) — disk itu tidak pernah terdaftar di `config/filesystems.php` (biasanya di-fake otomatis oleh PHPUnit), jadi upload dokumen klien gagal 500.

**Cara mendiagnosis insiden semacam ini ke depan:** jangan percaya "passed" kalau baru pertama kali lihat test itu lulus — matikan server manual (`bash tests/e2e/start-server.sh`), curl halaman yang bermasalah, cek `storage/logs/laravel.log` (perhatikan `Connection: mysql` vs `sqlite` di pesan error), dan cek `ps eww -p <pid server>` untuk lihat env var APA SAJA yang benar-benar diterima proses server (bukan cuma yang di-`export` di script).

**Prasyarat sebelum run:**

1. Server dan database E2E dibuat otomatis oleh `webServer` di port 8011. Server aplikasi di port 8000 dan database MySQL aplikasi tidak dipakai oleh test.
2. (Sekali saja) `npx playwright install chromium` kalau browser belum ter-download di mesin tersebut.

**Cara run:**

```bash
npm run test:e2e           # headless, semua project (setup 6 role + 4 project browser)
npm run test:e2e:ui        # mode UI interaktif
npm run test:e2e:report    # buka HTML report terakhir
```

Kalau editor menampilkan error merah di file `.ts` padahal test di atas tetap lulus, itu bukan error Playwright — biasanya TypeScript server editor butuh reload (`Developer: Reload Window`) setelah `typescript`/`@types/node` baru ter-install.

### 2.2 Resource test — Master data — ✅ selesai, 10/10 resource

Semua 10 resource master punya spec dan lulus matriks penuh (4 role × permission check + CRUD super-admin-only):

- `MsUnit`, `MsItemCategory`, `MsItem`, `MsClient`, `MsCompany`, `MsEmployee`, `MsBankAccount`, `MsProjectType`, `MsProjectWorkflow`, `MsStatus` — pola generik di `tests/e2e/resources/master-resource.ts` (`registerMasterResourceTests`), dipakai tiap file `ms-*.spec.ts` dengan konfigurasi per resource (slug, label, field, fungsi `fillCreate`).
- Test tambahan khusus: `ms-item.spec.ts` (unit pertama otomatis jadi base unit, tidak bisa dihapus), `ms-client.spec.ts` (Marketing bisa tambah kontak & dokumen client, termasuk upload file).

**Verifikasi akhir (6 November 2026):** `npm run test:e2e` → **60 passed, 36 skipped (by design — CRUD super-admin-only), 0 failed**, dikonfirmasi 2x run berturut-turut tanpa flaky.

### 2.3 Resource test — Transaksi — project hijau

- `resources/trans-project-hd.spec.ts`: akses daftar dan tombol Buat Project per role, pilihan Sales Order, validasi tanggal, salinan tahap dari workflow. Lulus 22 November.
- Quotation, Sales Order, Invoice, dan Payment belum punya spec resource. Lihat `resource-testing-strategy.md` §3.

### 2.4 Business flow test — dikelompokkan per tipe project

Alur makro sekarang (tanpa DP wajib, lihat [`../bisnis-type/konsultan.md`](../bisnis-type/konsultan.md)):

```text
Quotation ──Disetujui──► SO Berjalan                      ← flows/umum/quotation-to-so.spec.ts
   ──PPIC buat Project──► progress ≥ threshold ──► termin Siap Ditagih
          ──► Invoice ──► Payment Dikonfirmasi ──► termin Lunas
                ──► project 100% + semua termin Lunas ──► SO Selesai   ← flows/konsultan/*.spec.ts
Project Konstruksi ──► planning Draft ──► finalisasi ──► centang tahap ──► Kurva S
                                                          ← flows/konstruksi/*.spec.ts
Project ──► BAST dibuat, dicetak, diunggah, terkunci       ← flows/<tipe>/bast.spec.ts
```

| File | Isi | Status |
| --- | --- | --- |
| `flows/umum/quotation-to-so.spec.ts` | 3 test (Marketing): threshold duplikat ditolak (S-02), Ditolak tanpa SO, revisi lalu disetujui menghasilkan tepat satu SO (S-01) | Lulus 22 Nov |
| `flows/konsultan/alur-project.spec.ts` | 4 test (project Teknis, memakai PPIC/Finance/super_admin lewat `rolePage`): struktur tahap, progress, Ready to Bill, invoice, kunci tahap, pembayaran, penutupan otomatis, kendala, override, void invoice, tutup SO manual | Lulus 22 Nov |
| `flows/konstruksi/alur-project.spec.ts` | 4 test (Teknis): planning dari workflow difinalisasi lalu 11 tahap terbentuk, centang dengan tanggal, batal centang wajib alasan, invoice mengunci tahap dan override ke Belum selesai/Selesai, kendala membekukan centang, semua tahap + termin lunas menutup project dan SO | Lulus 22 Nov |
| `flows/konstruksi/planning.spec.ts` | 4 test: redirect ke Planning, daftar masalah (tanggal kosong, total bobot 95), tanggal di luar periode `fi-disabled`, finalisasi, struktur tahap terkunci, halaman Final read-only, role tanpa `ManagePlanning`; project Draft tanpa tahap; tambah tahap baru + urut ulang lewat drag (item disembunyikan dulu, gerakan mouse bertahap) lalu finalisasi mengikuti urutan baru; Edit Project menolak periode yang membuat tahap planning keluar periode, periode diperlebar diterima | Lulus 22 Nov |
| `flows/konstruksi/kurva-s.spec.ts` | 3 test: periode 4 minggu di masa lalu, tahap 40/60, tabel M1–M4 rencana 20/60/80/100 dan realisasi 0/40/40/40, deviasi M2 −20,00%, grafik tampil, unduh PDF (contoh disimpan `Kurva-S-contoh.pdf` di folder hasil test); tanpa planning final → 403; kendala hari ini menandai minggu berjalan (`has-issue`, "Terkendala") dan daftar kendala ("Masih terbuka", tahap, 1 hari), setelah diselesaikan tanggal selesai tampil | Lulus 22 Nov |
| `flows/konsultan/bast.spec.ts` | 2 test (project Teknis): akses menu per role; buat dari project, cetak PDF, unggah bertanda tangan, terkunci | Lulus 18, 21, dan 22 Nov |
| `flows/konstruksi/bast.spec.ts` | 1 test (Teknis): BAST I dan BAST II pada project Konstruksi (tahap dari planning final, tidak mencentang tahap) | Lulus 22 Nov |
| `flows/konsultan/alur-positif.spec.ts` | 2 test (Marketing): label tipe "Konsultan" tanpa "(Konsultan)", PDF quotation, project tanpa Planning/Kurva S/Centang, Sedang Dikerjakan tidak menambah progress (K-03); termin threshold 0 Siap Ditagih saat project dibuat, dua threshold terlampaui sekaligus (K-11), satu invoice dua termin, PDF invoice, kwitansi | Lulus 22 Nov |
| `flows/konsultan/alur-negatif.spec.ts` | 5 test (Marketing): Kirim hilang bila termin ≠ 100% atau tanpa item (BR-01); quotation Dikirim terkunci, edit 403 (BR-11); pembayaran ditolak (alasan wajib) tidak mengubah invoice/termin/SO, Pending mengunci batal invoice dan pembayaran kedua, Tutup SO ditolak selama invoice Belum Dibayar, invoice Lunas tidak bisa dibatalkan; Terkendala membekukan Ubah Status dan Override tetapi invoice tetap bisa dibuat (K-18), Teknis tidak bisa menyelesaikan kendala; satu SO satu project (K-01), tahap Terkendala wajib catatan dan tidak menambah progress | Lulus 22 Nov |
| `flows/konsultan/akses-role.spec.ts` | 1 test (Marketing + PPIC/Teknis/Finance): tombol quotation, SO, project, kendala, invoice, dan pembayaran per role; URL tanpa izin 403; pembanding role yang berhak | Lulus 22 Nov |
| `flows/konsultan/bast-negatif.spec.ts` | 6 test (Teknis + PPIC/Marketing/Finance/super_admin): B-01 project Terkendala boleh, Dibatalkan ditolak (tombol hilang, tidak ada di pilihan Project, URL `?project=` ditolak); B-02 tahap project lain tidak muncul; B-05 periode selesai sebelum mulai ditolak; B-06–B-10 dua BAST satu project, hapus Draft, Ditandatangani tanpa Ubah/Hapus/Unggah, edit 403, PDF tetap terunduh, status project/tahap/termin/SO tidak berubah; tombol Ubah di daftar BAST hanya untuk Draft; Marketing/Finance hanya melihat | Lulus 22 Nov (2x berturut-turut, lalu run folder Konsultan) |

**Pelajaran run Konstruksi 22 November** (semua bersumber dari timing/selector, kecuali satu bug aplikasi):

- Relation manager lazy dimuat Livewire lewat `x-intersect`: panel di bawah viewport tidak pernah dimuat. `openTab()` kini menggulir panel aktif ke layar.
- Aksi tahap me-redirect ke View; `.fi-modal` `toBeHidden` bukan penanda selesai. Helper `submitAndReloadStages()` menunggu event `load` lalu `openTab('Tahap')`.
- Panel kalender DatePicker tetap terbuka setelah memilih tanggal dan menutupi tombol modal; tutup dengan klik judul modal.
- Periode project spec tidak boleh bergantung tanggal run: `constructionPeriod()` di `planning-helpers.ts` memakai 5–25 bulan berjalan, atau bulan lalu bila hari ini tanggal 1–4. Tanpa itu, run tanggal 1–4 membuat hari ini jatuh sebelum tanggal mulai sehingga Kurva S tidak punya minggu berjalan (rentang hanya diperpanjang sampai hari ini bila project sudah lewat tanggal selesai). Centang, kendala, dan BAST tidak punya guard periode, jadi tidak terdampak.
- Repeater: drag SortableJS butuh item disembunyikan dulu (item terbuka lebih tinggi dari layar) dan gerakan mouse bertahap. Toast "Planning disimpan." dari simpanan sebelumnya ditunggu hilang sebelum simpan ulang.
- Pilih tanggal setelah `networkidle`: respons Livewire dari field `live(onBlur)` sebelumnya bisa menimpa tanggal yang baru dipilih.
- **Bug aplikasi:** `DateTimeStateCast::set()` Filament memakai `createFromFormat('Y-m-d')` yang mengisi jam sekarang, sehingga `maxDate(today)` menolak tanggal bawaan hari ini. `maxDate` diubah ke akhir hari (lihat `docs/work/2026-11-22.md`).

Rencana awal lima file (`quotation.spec.ts`, `so-term-to-invoice.spec.ts`, `invoice-to-payment.spec.ts`, `full-flow.spec.ts`) tidak dibuat; rantai invoice sampai pembayaran sekarang tercakup di `konsultan-project.spec.ts`. Celah yang masih terbuka ada di [`business-flow-strategy.md`](business-flow-strategy.md) §3.

**Run pertama 8 November — contoh lagi bahwa "benar secara statis" ≠ "hijau".** Seluruh assertion `quotation-to-so.spec.ts` sudah dicocokkan ke kode app lebih dulu (label action, slug, nama status dari `ms_status`, `company.legal_name`, nominal termin dari `RecalculateQuotationService`, empty-state tabel) dan tidak ada satu pun yang salah tulis — tapi **kedua test tetap gagal 90s timeout di langkah pertama**, karena satu baris helper:

```ts
// SALAH — tidak akan pernah match, walau modalnya terbuka penuh
page.getByRole('dialog').or(page.getByRole('alertdialog')).filter({ visible: true })
```

**Gotcha penting untuk SEMUA spec yang menyentuh modal Filament:** elemen `role="dialog"` Filament adalah `<div role="dialog" class="fi-modal fi-absolute-positioning-context">` (lihat `vendor/filament/support/resources/views/components/modal/index.blade.php:132`) — ia cuma *positioning context*, anak-anaknya yang absolutely-positioned, jadi **elemen dialog-nya sendiri tidak punya bounding box**. `filter({ visible: true })` mensyaratkan bounding box tidak kosong → tidak pernah cocok, padahal seluruh isi modal visible dan interaktif. Ciri khas di `error-context.md`: semua anak modal dapat `ref`, tapi barisan `dialog "…"` sendiri tanpa `ref`.

Pakai penanda milik Filament sendiri:

```ts
page.locator('.fi-modal.fi-modal-open[role="dialog"], .fi-modal.fi-modal-open[role="alertdialog"]')
```

`fi-modal-open` di-bind lewat `x-bind:class` saat modal terbuka, dan modal tertutup kena `display:none` dari `x-show` — jadi tidak perlu filter visibility sama sekali. Setelah perbaikan ini: 6 passed, 2x run berturut-turut, ~24 detik.

Catatan: race `Item → Unit` yang sebelumnya dicurigai (opsi `Unit` dihitung dari `$get('item_id')` lewat `->live()`) **tidak muncul** di 3 run berturut-turut. Belum terbukti sebagai masalah; tetap diawasi kalau nanti ada kegagalan sporadis di langkah pemilihan Unit.

Gap cakupan yang diketahui di file itu per 8 November (semuanya **bisa** ditutup lewat E2E; poin 3 dan 4 masih berlaku, sisanya dirangkum ulang di `business-flow-strategy.md` §3):

1. Validasi BR-01 (total termin ≠ 100%; syarat "tepat satu DP threshold-0" sudah dihapus 15 Nov) — belum diuji sama sekali. Assert subheading `"Lengkapi quotation sebelum dikirim: …"` + tombol `Kirim Penawaran` absen.
2. Kunci BR-11 baru setengah — cuma cek link `Ubah Detail` hilang; belum cek tombol `Buat item`/`Buat skema termin`/`Ubah`/`Hapus` ikut hilang (guard aslinya di `isDraft()` kedua relation manager), dan belum cek `goto(editUrl)` saat status `Dikirim` menghasilkan 403.
3. Nol coverage role-negatif — `test.skip` membuang 3 project role lain, jadi tidak ada assertion bahwa Finance/Teknis tidak bisa `Setujui Penawaran`.
4. Notifikasi sukses action (`Quotation disetujui dan Sales Order dibuat.` dll) tidak di-assert, padahal spec resource master konsisten melakukannya.
5. Risiko race `Item → Unit` di `createDraftQuotation` — `Item` itu `->live()` dan opsi `Unit` dihitung dari `$get('item_id')`, jadi butuh satu round-trip Livewire sebelum `Unit` dipilih. Kelas bug yang sama dengan race "submit sebelum Select selesai" yang sudah di-fix 6 November di `master-resource.ts`.

Lihat `business-flow-strategy.md` untuk strategi per file.
