# Status dan Pekerjaan Terbuka

**Diperbarui:** 16 Desember 2026.

Ini satu-satunya tempat mencatat status. Hapus baris yang sudah selesai; riwayatnya ada di Git.

## 1. Kondisi sekarang

Alur Konsultan, Konstruksi, dan Support Service sudah ada di aplikasi, dari quotation sampai lunas. Portal Client (`/portal`, Penawaran Tambahan 2) sudah di `main` dan staging sejak 16 Desember 2026. Migration sudah dirapikan menjadi 37 file. Pemilik project sedang melakukan uji manual di staging. Database production **belum dibuat**. Yang belum ada tercantum di bawah dan di bagian "Belum ada" tiap modul.

## 2. Perlu diperbaiki

| Hal | Keterangan |
| --- | --- |
| Simulasi Support Service memakai aturan lama | `tests/simulasi/support-service-setahun.php` masih mengharapkan LKH boleh mundur 3 hari dan Half Service tepat 3 hari |

## 3. Menunggu keputusan

| Hal | Yang perlu diputuskan | Siapa |
| --- | --- | --- |
| Tagihan selama layanan ditangguhkan | Aturan yang berjalan adalah keputusan sementara | Pelanggan |
| Masa berlaku quotation | Perlu kolom tanggal, atau tetap 30 hari di PDF | Pemilik project |
| Kolom Keputusan di [selisih.md](diagram/selisih.md) | Sebagian masih kosong | Pemilik project |
| Migrasi Data Lama (Penawaran Tambahan 2) | Rancangan siap di [task/migrasi-data-lama/](task/migrasi-data-lama/README.md), ±16 hari kerja, harus selesai sebelum go live. Ditunda sampai klien mengonfirmasi | Pelanggan |
| `LOG_STACK=daily` di `.env` staging | Supaya `laravel.log` tidak membesar terus | Pemilik project |

## 4. Ditunda

- **Halaman Isi LKH dan Gantt** masih memakai HTML sendiri, bukan komponen Filament. Tanyakan dulu sebelum menulis ulang.
- **Log pekerjaan ulang (BR-08).** Baru ada di enum.

## 5. Celah test

- Penolakan revisi planning yang menurunkan progres di bawah termin Lunas belum punya E2E. Sudah dicoba lewat service di SQLite sementara, 9 Desember. Real case hanya menguji penolakan perubahan bobot tahap yang sudah ditagih.
- PPN Include belum punya E2E. PPN Exclude sudah dicakup skenario real case.
- Pembagian penerima email per role belum diuji lewat E2E, karena semua karyawan contoh memakai satu alamat. Real case memeriksa email terkirim dan subjeknya.
- Unggah dokumen karyawan belum punya E2E.

## 6. Sebelum production

Ikuti checklist di [deployment.md](panduan/deployment.md) §4. Dua yang paling mudah terlewat: mematikan `SANITRA_ALLOW_FUTURE_COMPLETION_DATE`, dan mengganti password akun contoh.
