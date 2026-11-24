# Task 07 — Permission, Notifikasi, Job Terjadwal, Dashboard

## 1. Role baru [Q2]

- [ ] `RoleName`: `Operator = 'Operator'`, `Supervisor = 'Supervisor'`.
- [ ] `UserSeeder`: contoh akun operator dan supervisor (employee + user) untuk lokal dan E2E; `tests/e2e/fixtures/roles.ts` dan `auth.setup.ts` ditambah dua role ini.

## 2. Matriks izin

| Izin | super_admin | Admin | Teknis | Supervisor | Operator | Finance | Marketing | PPIC |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Master Daftar Pekerjaan IPAL (`*:MsServiceChecklistHd`) | CRUD | CRUD | Lihat | Lihat | – | – | – | – |
| Kontrak: lihat (`ViewAny/View:TransServiceContract`) | ✓ | – | ✓ | ✓ | – | ✓ | ✓ | ✓ |
| Kontrak: buat/ubah, operator (`Create/Update:TransServiceContract`) | ✓ | – | ✓ | – | – | – | – | – |
| Tutup periode (`ClosePeriod:TransServiceContract`) | ✓ | – | ✓ | – | – | – | – | – |
| Cetak Laporan Pemeliharaan | Semua pemegang lihat kontrak | | | | | | | |
| Isi dan kirim LKH (`Fill:TransServiceDailyHd`) | ✓ | – | – | – | ✓ | – | – | – |
| Lihat LKH (`ViewAny/View:TransServiceDailyHd`) | ✓ | – | ✓ | ✓ | milik sendiri | – | – | – |
| Verifikasi/tolak LKH (`Verify:TransServiceDailyHd`) | ✓ | – | – | ✓ | – | – | – | – |
| Catat kendala (`CreateIssue:TransProjectHd`) | ✓ | – | ✓ (ada) | – | – | ✓ (baru) | – | ✓ (ada) |
| Selesaikan kendala (`ResolveIssue:TransProjectHd`) | ✓ | – | ✓ (baru) | – | – | ✓ (baru) | – | ✓ (ada) |

Untuk project Support Service, "selesaikan kendala" juga dibatasi role pembuat (task 03 §6).

- [ ] `config/filament-shield.php` → `custom_permissions`: `ClosePeriod:TransServiceContract`, `Fill:TransServiceDailyHd`, `Verify:TransServiceDailyHd` dengan label Indonesia.
- [ ] `RoleSeeder` sesuai matriks; policy via `shield:generate --option=policies` untuk resource baru.
- [ ] Operator hanya melihat LKH miliknya: `getEloquentQuery()` resource LKH dibatasi `operator_employee_id` = employee user bila role Operator.
- [ ] `docs/permision.md`: tambah bagian Support Service.

## 3. Notifikasi

| Notifikasi | Penerima | Kapan |
| --- | --- | --- |
| `TermReadyToBillNotification` (sudah ada) | Finance | Aktivasi periode tanggal 1 |
| `ServiceContractRenewalNotification` (baru, email + database) | Semua user Marketing | `renewal_reminder_date`, sekali per kontrak |
| `ServiceDailyRejectedNotification` (baru, database) | Operator LKH | LKH ditolak |
| `ServiceDailySubmittedNotification` (baru, database, opsional) | Supervisor kontrak | LKH dikirim |
| Project issue dibuka/diselesaikan | Marketing, Finance, Teknis (database) | Hold dan lanjut layanan |

- [ ] View email `resources/views/emails/service-contract-renewal.blade.php` mengikuti `SanitraMail` (logo perusahaan): kode kontrak, client, lokasi, tanggal berakhir, tautan ke kontrak.

## 4. Job terjadwal (`routes/console.php`)

- [ ] Command `service:activate-periods` → `ActivateServicePeriodsService`; `Schedule::command(...)->dailyAt('00:10')`.
- [ ] Command `service:renewal-reminders` → `SendRenewalRemindersService`; `->dailyAt('07:00')`.
- [ ] Keduanya `->withoutOverlapping()` dan idempoten; opsi `--date=` untuk pengujian.
- [ ] `docs/deployment.md`: pastikan cron `schedule:run` aktif di server (staging dan produksi).

## 5. Dashboard

- [ ] Widget Teknis/Supervisor: **Kepatuhan Jadwal** — hari layanan periode berjalan tanpa LKH, per kontrak (SRS "Pantau Kepatuhan Jadwal").
- [ ] Widget Supervisor: LKH menunggu verifikasi.
- [ ] Widget Marketing: kontrak yang akan berakhir ≤ 3 bulan.
- [ ] Widget Finance: periode berjalan dengan invoice belum lunas, dan project Support Service yang Terkendala.
