# Status dan Pekerjaan Terbuka

**Diperbarui:** 9 Desember 2026.

Ini satu-satunya tempat mencatat status. Hapus baris yang sudah selesai; riwayatnya ada di Git.

## 1. Kondisi sekarang

Alur Konsultan, Konstruksi, dan Support Service sudah ada di aplikasi, dari quotation sampai lunas. Pemilik project sedang melakukan uji manual. Yang belum ada tercantum di bawah dan di bagian "Belum ada" tiap modul.

## 2. Perlu diperbaiki

| Hal | Keterangan |
| --- | --- |
| Simulasi Support Service memakai aturan lama | `tests/simulasi/support-service-setahun.php` masih mengharapkan LKH boleh mundur 3 hari dan Half Service tepat 3 hari |

## 3. Menunggu keputusan

| Hal | Yang perlu diputuskan | Siapa |
| --- | --- | --- |
| BAST sederhana | Penawaran Tambahan no. 6–7 menyebut master butir, template, dan BAST Support Service. Konfirmasi tertulis atas format sederhana belum tercatat | Pelanggan |
| Tagihan selama layanan ditangguhkan | Aturan yang berjalan adalah keputusan sementara | Pelanggan |
| Perpanjangan kontrak layanan | Alurnya. Sekarang hanya ada email pengingat; status Diperpanjang belum dipakai | Pemilik project |
| LKH Draft yang lewat hari | Cukup diberi penanda, atau statusnya diubah otomatis | Pemilik project |
| Sales Order yang ditutup manual | Labelnya tetap "Selesai", walau alasannya Dibatalkan | Pemilik project |
| Masa berlaku quotation | Perlu kolom tanggal, atau tetap 30 hari di PDF | Pemilik project |
| Email ke klien | Dikirim lewat tombol atau otomatis | Pemilik project |
| Kolom Keputusan di [selisih.md](diagram/selisih.md) | Masih kosong | Pemilik project |

## 4. Ditunda

- **Template Excel planning.** Membingungkan saat uji manual 7 Desember: tahap dan sub-pekerjaan tampak sejajar, format tanggal tidak dijelaskan, dan arti kolom Poin tidak jelas.
- **Bukti pembayaran di disk publik.** File-nya bisa dibuka siapa pun yang punya URL-nya.
- **Email lewat antrean.** Sekarang pengguna menunggu sampai email selesai dikirim.
- **Halaman Isi LKH dan Gantt** masih memakai HTML sendiri, bukan komponen Filament. Tanyakan dulu sebelum menulis ulang.
- **Log pekerjaan ulang (BR-08).** Baru ada di enum.

## 5. Celah test

- Penolakan revisi planning yang menurunkan progres di bawah termin Lunas belum punya E2E. Sudah dicoba lewat service di SQLite sementara, 9 Desember. Real case hanya menguji penolakan perubahan bobot tahap yang sudah ditagih.
- PPN Include belum punya E2E. PPN Exclude sudah dicakup skenario real case.
- Isi dan penerima email terjadwal belum diuji lewat E2E. Real case hanya memeriksa jumlah pengingat yang dilaporkan perintahnya.
- Unggah dokumen karyawan belum punya E2E.

## 6. Sebelum production

Ikuti checklist di [deployment.md](panduan/deployment.md) §4. Dua yang paling mudah terlewat: mematikan `SANITRA_ALLOW_FUTURE_COMPLETION_DATE`, dan mengganti password akun contoh.
