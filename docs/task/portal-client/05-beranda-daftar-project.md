# 05 — Beranda dan Daftar Project

Halaman pertama yang dilihat klien. Acuan: README §4 (Beranda, Daftar Project), P3, P6, P7.

## Tujuan

Klien langsung melihat semua project Konsultan/Konstruksi miliknya beserta progresnya, enak dibuka di HP.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Filament/Client/Pages/Dashboard.php` (baru) | Beranda |
| `app/Filament/Client/Widgets/ClientProjectCards.php` + view (baru) | Kartu per project |
| `app/Filament/Client/Resources/Projects/ProjectResource.php` (baru) | Resource read-only atas `TransProjectHd` |
| `app/Filament/Client/Resources/Projects/Tables/ProjectsTable.php`, `Pages/ListProjects.php` (baru) | Daftar project |

## 1. Beranda

Kartu bertumpuk (1 kolom di HP, 2–3 di layar lebar), satu per project dari `ClientPortalProjectScope`:

- Nama, kode, tipe (Konsultan/Konstruksi), status (badge warna sama dengan `dashboard`).
- Progres (%) memakai kolom progres project yang sama dengan tampilan internal, dengan bar.
- Tanggal mulai dan selesai.
- Penanda **Terlambat** hanya untuk Konstruksi; ambil dari logika yang sudah dipakai kartu ringkasan Konstruksi internal (paket konstruksi-bertingkat 05), jangan dihitung ulang dengan rumus baru.
- Kartu bisa diklik ke detail (task 06/07).
- Tidak ada nilai kontrak atau data keuangan (Q1).
- Klien tanpa project: pesan kosong yang ramah.

Urutan: project berjalan dulu, lalu Selesai (P7), lalu terbaru.

## 2. Daftar Project

`ProjectResource` di panel `client`:

- `getEloquentQuery()` memakai `ClientPortalProjectScope` (task 02). `canCreate/canEdit/canDelete` = false.
- Kolom: kode, nama, tipe, status, progres, tanggal mulai, tanggal selesai.
- Pencarian kode/nama, filter status dan tipe.
- Satu aksi: **Lihat**.
- Eager load tipe dan status (hindari N+1).

## Selesai bila

- Akun portal klien A hanya melihat project Konsultan/Konstruksi klien A, termasuk yang Selesai; project Support Service tidak muncul.
- Beranda dan daftar rapi di 375×812.

## Cara uji

- Siapkan klien dengan project Konsultan, Konstruksi, Support Service, dan klien lain dengan project sendiri (seeder E2E atau data lokal).
- Bandingkan progres di portal dengan halaman project internal.
- E2E task 10 butir 2 dan 4.
