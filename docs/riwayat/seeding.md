# Data awal master Sanitra

> **Arsip, bukan acuan.** Digantikan [seeding.md](../panduan/seeding.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

`SanitraMasterSeeder` mengisi seluruh 11 tabel master. `DatabaseSeeder` memanggil seeder ini, sehingga perintah seed standar juga mengisinya.

## Sumber dan batas data

Data perusahaan, kelompok layanan, produk penunjang, dan nama organisasi diambil dari [situs Sanitra](https://sanitra.co.id/), [halaman kontak](https://sanitra.co.id/kontak/), dan [portofolio](https://sanitra.co.id/portfolio/). Situs tidak menyediakan identitas pegawai, PIC pelanggan, detail kontak pelanggan, rekening bank, SKU, atau SOP proyek. Seeder memberi penanda jelas untuk data tersebut; jangan menganggapnya data resmi.

| Master | Isi awal | Status data |
| --- | --- | --- |
| Perusahaan | Sanitra Group (ID 1, induk), PT Sanitra Sapta Utama (Konsultan), PT Almahyra Lingkungan Lestari (Konstruksi), PT Sanitra Tirta Layanan (Support Service, nama sementara) | Kontak Sanitra dari [halaman kontak resmi](https://sanitra.co.id/kontak/); kontak Almahyra dari materi promosi (alamat belum diisi); logo belum diisi |
| Pegawai | 11 karyawan contoh (nama wajar, bukan data karyawan asli): staf pusat di Sanitra Group, satu Teknis per perusahaan pelaksana, Supervisor dan dua Operator di perusahaan Support Service | Email semua ke email pemilik project untuk uji notifikasi; telepon `-`; ganti sebelum produksi |
| Pengguna | 10 akun login: `super@`, `marketing@`, `finance@`, `admin@`, `ppic@`, `operator@`, `supervisor@`, dan Teknis per perusahaan: `teknis@` (Konsultan), `teknis.konstruksi@`, `teknis.ss@` (semua `@gmail.com`) | Akun dev; password seragam, ganti sebelum produksi. Teknis hanya melihat project perusahaannya |
| Role | Marketing, Finance, Teknis, dan `super_admin` beserta permission melalui `RoleSeeder`; user contoh mendapat role melalui `UserSeeder` | Role Spatie Permission; permission standar dibuat Shield dan dipastikan ada oleh seeder |
| Klien | Tujuh organisasi dari portofolio, aktif | Alamat, email, dan telepon umum dari sumber publik (dicari 6 Desember 2026); yang tidak ditemukan dikosongkan dan dicatat di deskripsi klien |
| Tipe proyek | Konsultan Perizinan Lingkungan, Konsultan Perizinan Ringkas (Uji), Konstruksi IPAL, Konstruksi IPAL Ringkas (Uji), Pemeliharaan IPAL (Support Service); masing-masing menunjuk perusahaan pelaksananya | Tipe "(Uji)" untuk uji manual singkat |
| Alur proyek | Konsultan 10 tahap, Konsultan ringkas 4 tahap, Konstruksi 11 tahap bersub, Konstruksi ringkas 5 tahap; Support Service tanpa tahap | Template contoh; sesuaikan dengan SOP |
| Kategori item | Jasa Konsultan, Jasa Konstruksi, Jasa Pemeliharaan | Satu kategori per alur kerja |
| Satuan | Jam, hari, bulan (`waktu`); unit, liter, kilogram, paket (`barang`) | Satuan kerja contoh |
| Item dan satuan item | Delapan entri katalog generik, masing-masing satu satuan dasar | Contoh katalog; bukan SKU, spesifikasi, atau harga resmi |
| Rekening bank | BCA, Mandiri, BNI — `account_name = PT Sanitra Sapta Utama` | Nomor rekening perlu diperbarui ke nomor resmi sebelum produksi |
| Status | 25 status dari enum quotation, order, project, detail project, term, invoice, dan payment | Mengikuti definisi aplikasi |

Email dengan domain `.invalid`, tanda `-` pada telepon, dan teks `Belum diverifikasi` sengaja dipakai agar data yang belum tersedia tidak terlihat seperti kontak asli. Verifikasi dan perbarui sebelum mengaktifkan klien, pegawai, atau rekening.

## Menjalankan

Setelah migrasi penambahan kolom Company selesai:

```bash
php artisan db:seed --class=SanitraMasterSeeder --no-interaction
```

Atau jalankan `php artisan db:seed --no-interaction` untuk memanggil `DatabaseSeeder`. Seeder menggunakan akun `super@gmail.com` (dibuat via `firstOrCreate`) sebagai pengguna audit selama proses seed untuk mengisi `created_by`. Tidak ada akun phantom yang dibuat.

Seeder dapat dijalankan ulang. Baris dicocokkan berdasarkan identitas stabil dan baris yang sudah ada (termasuk yang soft deleted) tidak dibuat ulang. Master lainnya tidak diubah. Jika katalog awal perlu diperbarui, edit melalui panel atau migrasi data tersendiri.

Seeder mensyaratkan Sanitra Group menempati ID 1, aktif, dan tanpa induk; perusahaan lain menjadi anaknya. Jika ID 1 sudah dipakai perusahaan lain, seeder berhenti dengan pesan kesalahan: jalankan pada database baru (`migrate:fresh --seed`). Migration penambahan alamat, kode pos, logo, dan indeks unik kode Company sudah disiapkan tetapi belum dijalankan.

Employee di-lookup berdasarkan `name + company_id` (bukan email), sehingga aman dijalankan ulang. Import Employee memerlukan Company yang sudah ada dan hanya menerima jabatan dari enum aplikasi.

Kode otomatis `COM`, `EMP`, `CLI`, `PTY`, `IC`, `ITM`, dan `BNK` dibuat melalui `GenerateCodeService` hanya untuk baris baru. Sebelum seed, seeder menyelaraskan `sys_code_sequence` dengan nomor tertinggi yang sudah ada, termasuk baris soft deleted. Nomor berikutnya tetap meningkat saat seed dijalankan ulang atau setelah ada kode master lama yang lebih tinggi. Kode satuan dan status merupakan kode tetap, bukan nomor otomatis.
