# Task 08 — Testing E2E

> Hanya Playwright di `tests/e2e`. Jangan membuat test PHPUnit dan jangan menjalankan `php artisan test`. Jalankan E2E hanya bila pemilik project meminta, dengan preflight di [testing-safety.md](../../testing-safety.md) §3.1.

**Folder:** `tests/e2e/flows/support-service/` (helper di `flows/helpers/service-helpers.ts`), master di `tests/e2e/resources/ms-service-checklist.spec.ts`.

**Tanggal:** periode bergantung bulan kalender dan job tanggal 1. Test memakai command `service:activate-periods --date=` (lewat endpoint/command khusus E2E yang hanya aktif di environment `testing`) atau kontrak yang dimulai bulan berjalan, agar tidak bergantung tanggal run.

## 1. Master

- [ ] `ms-service-checklist.spec.ts`: CRUD master per role (`registerMasterResourceTests`), data awal 9 grup/25 pekerjaan, grup satu baris wajib 1 pekerjaan.

## 2. Alur positif (`alur-positif.spec.ts`)

- [ ] Quotation Support Service: Pakai Template "Support Service 12 bulan", threshold tersembunyi, total 100% → SO → project tanpa tab Tahap.
- [ ] Buat kontrak Half Service (Senin, Rabu, Jumat), mulai tanggal 1 bulan berjalan, 12 bulan: 12 periode, periode bulan berjalan Berjalan, termin-nya Siap Ditagih (tagih di awal), pengingat = akhir − 3 bulan.
- [ ] Operator (viewport mobile 375×812): isi LKH hari layanan, "Semua Normal & Sudah", satu pekerjaan K dengan keterangan, tambah Lain-lain, foto, kirim.
- [ ] Supervisor: tolak dengan alasan → operator perbaiki dan kirim ulang → supervisor verifikasi.
- [ ] Belum bayar tetap dilayani: invoice periode belum dibayar, LKH tetap bisa diisi, badge Belum Dibayar.
- [ ] Cetak Laporan Pemeliharaan (PDF terunduh, nama file benar); tutup periode dengan file bertanda tangan → periode Ditutup, progres project naik.

## 3. Alur negatif (`alur-negatif.spec.ts`)

- [ ] Kontrak < 12 bulan, mulai bukan tanggal 1, akhir bukan akhir bulan, jumlah termin ≠ jumlah bulan, Half Service bukan 3 hari: ditolak dengan pesan.
- [ ] LKH di hari non-layanan, tanggal masa depan, [Q3] lebih dari 3 hari ke belakang, oleh operator yang tidak bertugas: ditolak.
- [ ] Kirim LKH dengan baris kosong atau K/R tanpa keterangan: ditolak.
- [ ] Tutup periode sebelum bulan berakhir atau tanpa file: ditolak.
- [ ] Periode ditutup: LKH di periode itu tidak bisa diubah.

## 4. Tunggakan dan hold (`hold.spec.ts`)

- [ ] Finance mencatat kendala tunggakan → project Terkendala → operator melihat "Layanan sedang ditangguhkan", LKH tidak bisa diisi.
- [ ] Selama hold, aktivasi periode bulan berikutnya tetap membuat termin Siap Ditagih.
- [ ] Teknis tidak bisa menyelesaikan kendala buatan Finance (tombol tidak ada, service menolak); Finance menyelesaikan → project Berjalan → LKH bisa diisi lagi.
- [ ] Kendala buatan Teknis hanya bisa diselesaikan Teknis (pembanding).

## 5. Akses role (`akses-role.spec.ts`)

- [ ] Matriks task 07 §2: menu dan tombol per role (pembanding role yang boleh).
- [ ] Operator hanya melihat LKH miliknya.

## 6. Pengingat perpanjangan

- [ ] `service:renewal-reminders --date=` pada tanggal pengingat: notifikasi database Marketing muncul sekali; menjalankan ulang tidak menambah notifikasi.

## 7. Regresi

- [ ] Run penuh `npm run test:e2e` hijau; Konsultan dan Konstruksi tidak terdampak perubahan termin (threshold) dan issue (role pembuat).
- [ ] Catat hasil di `docs/testing/playwright-strategy.md` dan `docs/work/YYYY-MM-DD.md`.
