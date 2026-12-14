# 06 — Detail Project Konsultan

Halaman Lihat untuk project Konsultan. Acuan: README §4 (Detail Project, Konsultan; daftar "Tidak ditampilkan"), Q1, Q2.

## Tujuan

Klien melihat info project dan tahap Konsultan beserta statusnya, tanpa catatan internal.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Filament/Client/Resources/Projects/Pages/ViewProject.php` (baru) | Halaman Lihat, memilih isi per kategori |
| `app/Filament/Client/Resources/Projects/Schemas/ProjectInfolist.php` (baru) | Infolist portal |

Halaman Lihat ini juga dipakai task 07 (Konstruksi) dan 08 (dokumen); task ini membuat kerangka dan bagian Konsultan.

## Langkah

1. `ViewProject` me-resolve record lewat `ClientPortalProjectScope::findProjectOrFail()` sehingga ID milik klien lain atau Support Service menghasilkan 404 (README §4).
2. Bagian **Info project**: kode, nama, tipe, status, progres, tanggal mulai/selesai, lokasi bila ada. **PIC**: hanya nama PIC project (usulan Q2); tanpa foto, nomor HP, atau nama teknisi lain sampai Q2 diputuskan.
3. Bagian **Tahap** (Konsultan datar): nama, bobot, status (`ProjectStageStatus`, badge), tanggal selesai. Tanpa tombol centang/ubah.
4. Jangan tampilkan: kendala, log monitoring, catatan internal, termin/invoice/pembayaran (Q1), nilai kontrak.
5. Infolist ditulis baru di folder `Client`; **jangan** memakai ulang `TransProjectHdInfolist` internal agar field internal tidak ikut terbawa saat infolist internal berubah. Ikuti aturan modal/infolist 2 kolom yang dipakai project ini, teks panjang full span.

## Selesai bila

- Project Konsultan milik klien terbuka dengan info dan tahap yang sama dengan data internal.
- Membuka `/portal/projects/{id}` milik klien lain → 404.
- Tidak ada satu pun field dalam daftar "Tidak ditampilkan".

## Cara uji

- Bandingkan dengan halaman Lihat project internal untuk project yang sama.
- Coba ganti ID di URL ke project klien lain dan ke project Support Service klien sendiri: keduanya 404.
- E2E task 10 butir 4.
