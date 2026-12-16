# Data Awal (Seeding)

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

`SanitraMasterSeeder` mengisi data master, role, izin, dan akun contoh. `DatabaseSeeder` hanya memanggil seeder ini. **Isinya data contoh untuk development**, bukan data siap pakai di production.

Di database lokal dan server, seeder dijalankan pemilik project. Untuk database baru, buat dulu semua izin, karena Super Admin hanya mendapat izin yang sudah ada saat seeder berjalan:

```bash
php artisan shield:generate --all --option=permissions --panel=dashboard --no-interaction
```

Lalu isi datanya:

```bash
php artisan db:seed --class=SanitraMasterSeeder --no-interaction
```

## 2. Seeder yang ada

| Seeder | Isi | Dijalankan |
| --- | --- | --- |
| `SanitraMasterSeeder` | Memanggil semua seeder master dalam satu transaksi | Database baru |
| `StatusSeeder` | Status dari enum | Setiap ada status baru |
| `RoleSeeder` | Role dan izin | Setiap ada izin baru; menimpa perubahan manual |
| `SanitraTransactionSampleSeeder`, `KonstruksiSampleSeeder` | Transaksi contoh | Manual, hanya development |
| `DemoSupportServiceSeeder`, `DemoKonstruksiSeeder` | Satu project demo per alur, mulai tanggal 1 tiga bulan lalu; tanggal dihitung dari hari ini | Manual, untuk presentasi atau UAT (staging). Dilewati bila sudah ada |
| `E2eKonstruksiRingkasSeeder`, `E2eSupportServiceSeeder`, `E2ePortalClientSeeder` | Data khusus test (yang terakhir: project Konstruksi demo, BAST, dan akun Portal Client) | Hanya oleh `start-server.sh` |

`SanitraSeeder` adalah class dasar, bukan seeder yang dijalankan.

## 3. Asal data

| Data | Asal |
| --- | --- |
| Nama perusahaan, kelompok layanan, nama klien | Situs dan materi publik; nama perusahaan Support Service masih sementara |
| Kontak klien | Sumber publik; yang tidak ditemukan dikosongkan |
| Karyawan dan akun | Contoh |
| Rekening bank, item, dan tahap pekerjaan | Contoh; harus diganti dengan data resmi |

Tipe project berakhiran "(Uji)" dipakai untuk uji manual singkat.

## 4. Menjalankan ulang

- Data dicocokkan dengan identitasnya. Baris master yang sudah ada tidak dibuat dobel, termasuk yang sudah dihapus.
- Nomor kode diselaraskan dengan nomor tertinggi yang ada.
- Sanitra Group harus menempati ID 1, aktif, dan tanpa induk. Bila ID 1 dipakai perusahaan lain, seeder berhenti.

## 5. Sebelum production

Akun contoh memakai password seragam yang tertulis di kode. Ganti atau nonaktifkan semuanya, lalu isi data asli. Daftar lengkapnya ada di [deployment.md](deployment.md) §5.3.
