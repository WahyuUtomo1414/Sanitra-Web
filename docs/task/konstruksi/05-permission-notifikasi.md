# Task 05 — Permission, Notifikasi, dan Dashboard

**Tujuan:** hak akses Konstruksi mengikuti pembagian role 15 November 2026 (lihat [task/konsultan/04](../konsultan/04-permission-notifikasi.md) §2), ditambah izin planning.

## 1. Matriks izin

| Izin | super_admin | PPIC | Teknis | Marketing | Finance | Paket |
| --- | --- | --- | --- | --- | --- | --- |
| `UpdateStageStatus:TransProjectHd` (dipakai juga untuk centang/batal centang) | ✓ | ✓ | ✓ | – | – | A (sudah ada) |
| `Override:TransProjectHd` | ✓ | – | – | – | – | A (sudah ada) |
| `ManageStages:TransProjectHd` (struktur tahap tanpa planning) | ✓ | ✓ | – | – | – | A (sudah ada) |
| `ManagePlanning:TransProjectHd` (simpan draft dan finalisasi planning) | ✓ | ✓ | – | – | – | B (baru) |
| Lihat halaman Planning dan Kurva S, unduh PDF Kurva S | Semua pemegang `View:TransProjectHd` | | | | | B, C |

Tidak dibuat izin terpisah untuk centang karena maknanya sama dengan "ubah status tahap" dan role pemegangnya sama.

## 2. Pekerjaan

- [x] (di balik flag) [B] `config/filament-shield.php` → `custom_permissions`: `ManagePlanning:TransProjectHd` → `'Kelola Planning Project'`.
- [x] (di balik flag) [B] `RoleSeeder::ROLE_PERMISSIONS['PPIC']`: tambah `ManagePlanning:TransProjectHd`. Super admin otomatis.
- [x] (di balik flag) [B] `TransProjectHdPolicy`: tambah method `managePlanning()` bila policy dipakai untuk aksi kustom (ikuti pola izin kustom yang sudah ada).
  Tidak ditambah: izin kustom lain (`ManageStages`, `Override`, dan seterusnya) tidak punya method policy; aksi memanggil `->authorize('ManagePlanning:TransProjectHd')` dan `Gate::authorize()` langsung, mengikuti pola itu.
- [x] [A] Pastikan aksi Centang dan Batal Centang memanggil `Gate::authorize('UpdateStageStatus:TransProjectHd')` di `visible()` dan `action()`.
- [x] `docs/permision.md`: tabel "Izin aksi Project" ditambah Centang/Batal Centang dan Kelola Planning.
  Centang/Batal Centang sudah ditambahkan (paket A). Kelola Planning: paket B, di balik flag.

## 3. Notifikasi

- [x] [A] Tidak ada email baru yang diwajibkan SRS. `ProjectCreatedNotification` dan `TermReadyToBillNotification` berlaku apa adanya.
- [x] (di balik flag) [B] Teks email project dibuat (`resources/views/emails/project-created.blade.php`): untuk project Konstruksi dengan flag aktif, tambah kalimat `"Langkah berikutnya: susun dan finalisasi planning."`. Konsultan tidak berubah.

## 4. Dashboard [A]

- [x] `TeknisStatsWidget`: stat **Project Konstruksi berjalan** (alur kerja konstruksi, `on_progress` + `blocked`).
- [ ] (di balik flag) [C] Opsional: stat **Project terlambat** = project Konstruksi dengan deviasi Kurva S minggu berjalan < −5. Menghitung ini memanggil kalkulator per project; batasi ke project aktif dan pertimbangkan biaya query. Lewati bila tidak diminta.
  Dilewati sesuai perintah 21 November 2026.
- [x] `ProjectStatusChart`: tidak berubah (status project sama).

## Verifikasi

- Hitung di `RoleSeeder`: PPIC punya 9 izin berakhiran `TransProjectHd` setelah paket B. Seeder tidak dijalankan agent.
- `php -l`, Pint.

Perintah database dijalankan pemilik project: `shield:generate --all --option=permissions --panel=dashboard --no-interaction` lalu `db:seed --class=RoleSeeder`.

## Selesai bila

Setiap role melihat tombol Konstruksi sesuai matriks, dan aksi ditolak di server bila dipanggil tanpa izin.
