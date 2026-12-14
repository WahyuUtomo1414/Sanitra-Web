# 08 — Dokumen BAST

Klien mengunduh BAST yang sudah ditandatangani. Acuan: README §4 (Dokumen), [bast/README.md](../bast/README.md).

## Tujuan

Di detail project, klien melihat dan mengunduh BAST berstatus **Signed** milik project itu, lewat tautan bertanda tangan yang sudah ada.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Filament/Client/Resources/Projects/Pages/ViewProject.php` atau relation manager portal (baru) | Bagian/tab Dokumen |
| `app/Services/Client/ClientPortalProjectScope.php` | Dipakai dengan `$projectRelation = 'project'` |

## Langkah

1. Query `TransBast` dengan scope `ClientPortalProjectScope::apply($query, $user, 'project')`, filter project yang dibuka dan `BastStatus::Signed`. Draft dan Complete tidak tampil.
2. Kolom: nomor/judul dokumen (`document_title`), jenis (Dengan Pemeriksaan/Langsung, `BastKind`), tanggal, tombol **Unduh**.
3. Tautan unduh memakai route `private-file` (`/berkas?path=`, `URL::temporarySignedRoute` di `AppServiceProvider`) untuk file BAST bertanda tangan. Tautan dibuat saat halaman dirender, berlaku singkat, dan hanya untuk file BAST yang lolos query di langkah 1. Jangan membuat tautan dari path yang dikirim browser.
4. Tidak ada unggah, ubah, atau cetak ulang BAST dari portal.
5. Project tanpa BAST Signed: pesan "Belum ada dokumen".

## Selesai bila

- BAST Signed project itu terunduh dari portal; BAST Draft/Complete tidak tampil.
- BAST milik project klien lain tidak bisa diunduh (tidak ada tautannya; mengganti ID project di URL → 404).
- Tautan yang kedaluwarsa ditolak oleh route yang sudah ada.

## Cara uji

- Siapkan project dengan satu BAST Signed dan satu Draft.
- Salin tautan unduh, tunggu kedaluwarsa, buka lagi: ditolak.
- E2E task 10 (tambahan butir 2).

## Hasil (15 Desember 2026)

- Bagian Dokumen BAST di detail project (`filament/client/project-documents.blade.php`) dari `BuildClientPortalProjectService::signedBasts()`: hanya BAST project itu, `client_id` sama, status Signed; tautan unduh sementara 5 menit (`Storage::disk('local')->temporaryUrl`, rute `/berkas?path=`) dengan pemeriksaan folder `documents/bast/{id}` seperti halaman BAST internal.
- **Belum dicek:** data demo belum punya BAST Signed; tampilan "Belum ada dokumen" sudah dicek. Unduh BAST dicek di task 10.
