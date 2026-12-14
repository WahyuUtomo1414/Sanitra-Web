# 11 — UAT dan Penutup

Acuan: P9, README §9, [migrasi-data-lama/README.md](../migrasi-data-lama/README.md) M12.

## Tujuan

Portal diuji pengguna bersama modul lain dalam satu file UAT, dan dokumentasi modul diperbarui.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| File UAT gabungan (satu file bersama Migrasi Data Lama dan modul yang sudah ada, P9) | Skenario Portal Client |
| `docs/modul/portal-client.md` (baru) dan daftar modul di `docs/README.md` | Perilaku yang berlaku |
| `docs/status.md`, `docs/task/README.md`, README paket ini | Status |
| `docs/teknis/hak-akses.md` | Role `Client`, permission akun portal |

## 1. Skenario UAT

Ditulis dalam file UAT gabungan (P9), bagian "Portal Client". Lokasi dan format mengikuti file UAT yang disepakati untuk Migrasi Data Lama; jangan membuat file UAT terpisah.

| No | Pelaku | Skenario | Hasil yang diharapkan |
| --- | --- | --- | --- |
| 1 | Marketing | Buat akun portal untuk klien dengan project berjalan | Akun dibuat, password diserahkan langsung |
| 2 | Marketing | Buat akun untuk klien tanpa SO/project | Ditolak dengan pesan |
| 3 | Klien | Login `/portal` dari HP | Kartu project tampil |
| 4 | Klien | Buka project Konstruksi | Gantt dan Kurva S sama dengan laporan internal; PDF terunduh |
| 5 | Klien | Buka project Konsultan | Tahap dan status tampil |
| 6 | Klien | Unduh BAST | BAST Signed terunduh |
| 7 | Klien | Ganti password | Login ulang dengan password baru |
| 8 | Klien | Buka `/dashboard` | Ditolak |
| 9 | PPIC | Nonaktifkan akun | Klien langsung keluar |

## 2. Pertanyaan terbuka

Sebelum UAT, minta keputusan pemilik project untuk Q1 (termin/invoice), Q2 (nama/foto PIC), Q3 (bahasa) dan catat di README §9. Implementasi task 05–07 memakai usulan (Q1 tidak, Q2 hanya nama PIC, Q3 Bahasa Indonesia); bila keputusan berbeda, buat task tambahan.

## 3. Dokumentasi

- `docs/modul/portal-client.md`: siapa membuat akun, syarat P5, apa yang dilihat klien, apa yang tidak.
- Tandai README paket ini "Selesai" dengan tanggal, dan perbarui baris Portal Client di `docs/task/README.md`.

## Selesai bila

- Skenario UAT tertulis di file gabungan dan dijalankan bersama pemilik project/klien.
- Q1–Q3 punya keputusan tertulis.
- Dokumen modul dan status diperbarui.
