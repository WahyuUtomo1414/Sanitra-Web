# Testing E2E

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Playwright di `tests/e2e` adalah satu-satunya test otomatis. PHPUnit tidak dipakai, dan E2E hanya dijalankan bila pemilik project meminta.

Test berjalan di server sendiri, port 8011, dengan SQLite sementara yang dibuat ulang setiap kali. **Baca [testing-safety.md](../testing-safety.md) sebelum menjalankannya**, karena kesalahan di bagian ini pernah menulis ke MySQL lokal.

## 2. Menjalankan

Sebelum mulai:

1. Pastikan `bootstrap/cache/config.php` tidak ada. Bila ada, laporkan, lalu jalankan `php artisan config:clear`.
2. Pastikan port 8011 kosong: `lsof -i :8011`.
3. Pastikan `php -v` menunjukkan 8.4.
4. Sekali saja per laptop: `npx playwright install chromium webkit`.

Semua test:

```bash
npm run test:e2e
```

Satu file di satu role:

```bash
npx playwright test tests/e2e/flows/konsultan/bast.spec.ts --project=chromium-teknis
```

Skenario real case, satu project per tipe dari quotation sampai Sales Order selesai (sekitar 8 menit, tidak ikut `test:e2e`):

```bash
npm run test:e2e:real-case
```

Laporan terakhir:

```bash
npm run test:e2e:report
```

Setelah selesai, pastikan `storage/logs/laravel.log` tidak mendapat baris `Connection: mysql` baru.

## 3. Susunan

| Lokasi di `tests/e2e` | Isi |
| --- | --- |
| `start-server.sh` | Server dan database terisolasi |
| `auth.setup.ts`, `fixtures/roles.ts` | Login tiap role, sekali di awal |
| `resources/` | Test per halaman: daftar, form, izin |
| `flows/umum`, `konsultan`, `konstruksi`, `support-service`, `portal-client` | Test alur bisnis |
| `flows/real-case/` | Konsultan 2 bulan, Konstruksi 4 bulan, Support Service 12 bulan; config `playwright.real-case.config.ts` |
| `flows/helpers/` | Langkah yang dipakai berulang |

Project browser di `playwright.config.ts`:

| Project | Dipakai untuk |
| --- | --- |
| `chromium-super-admin`, `-marketing`, `-finance`, `-teknis` | Semua spec |
| `chromium-teknis-konstruksi` | Spec Konstruksi, karena Teknis hanya melihat project perusahaannya |
| `webkit-super-admin` | Smoke dan Support Service, karena operator bisa memakai iPhone |

Spec alur umumnya dibatasi ke satu project dengan `test.skip`. Banyaknya test yang dilewati karena itu wajar. Role lain dibuka di dalam test dengan `rolePage(browser, '<role>')`.

## 4. Menulis test

- Buat data sendiri di dalam test. Jangan bergantung pada urutan file.
- Periksa juga perubahan yang dilakukan sistem, misalnya termin menjadi Siap Ditagih setelah tahap selesai.
- Uji role yang tidak berhak, bukan hanya jalur yang berhasil.
- Bila label atau perilakunya belum pasti, lihat halaman aslinya dulu. Jangan menebak.
- Jangan mengubah pengaman di `start-server.sh` tanpa izin.

Pola tampilan yang sering dibutuhkan:

| Hal | Perilaku |
| --- | --- |
| Setelah membuat data master | Pindah ke halaman Lihat |
| Setelah menyimpan perubahan | Tetap di halaman Ubah |
| Konfirmasi hapus | `alertdialog`; cari tombol Hapus di dalamnya |
| Menu tanpa izin | Tidak tampil; URL-nya menghasilkan 403 |
| Unggah file | Tunggu "Pengunggahan selesai" sebelum menyimpan |

## 5. Jebakan

- **`workers: 1` disengaja.** Dengan dua worker, notifikasi kadang hilang.
- **`--no-reload` di `start-server.sh` wajib.** Tanpanya, pengaturan SQLite tidak sampai ke proses yang melayani halaman.
- **Login dibatasi 5 kali per menit per alamat IP.** Ini bisa mengganggu bila login diulang di banyak test.
- **Jam palsu hanya ada di real case.** `app/Support/Testing/E2eClock.php` aktif bila `APP_ENV=testing` dan `SANITRA_E2E_CLOCK_FILE` terisi. Majukan jam hanya ke masa depan, karena cookie login dari masa lalu langsung kedaluwarsa. Jam browser tidak ikut berubah, jadi pilih tanggal lengkap dengan `chooseFullDate`.
- **Email real case ditampung `flows/real-case/mailbox.ts`** di 127.0.0.1 port 8025. Tidak ada email yang keluar dari laptop.

## 6. Yang tidak dicakup

- BR-02 (nilai termin terkunci) tidak bisa dicoba dari browser, karena quotation yang disetujui hanya bisa dilihat.
- Celah lain dicatat di [status.md](../status.md) dan di bagian Test tiap modul.

## 7. Simulasi Support Service

`tests/simulasi/jalankan.sh` menjalankan simulasi kontrak satu tahun di SQLite sementara. Hasilnya ditulis ke `/private/tmp/sanitra-simulasi-hasil.md`; per 17 Desember 2026 semua 78 pemeriksaan lulus.
