# Portal Client

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Portal Client adalah panel Filament kedua di `/portal` (panel `client`) untuk klien memantau project **Konsultan** dan **Konstruksi** miliknya: progres, Kurva S, Gantt, tahap, dan dokumen BAST. Semuanya hanya-baca. Project Support Service tidak tampil. Bagian dari Penawaran Tambahan 2; rancangan dan alasan tiap keputusan (P1–P9) ada di [task/portal-client/](../task/portal-client/README.md).

## 2. Alur

| No | Pelaku | Langkah |
| --- | --- | --- |
| 1 | Marketing, PPIC, Admin, Super Admin | Buka halaman Klien → tab **Akun Portal** → buat akun (nama, email, password awal). Akun hanya bisa dibuat bila klien punya SO Open atau project Konsultan/Konstruksi yang berjalan |
| 2 | Pembuat akun | Memberikan email dan password langsung ke klien. Aplikasi tidak mengirim email ke klien |
| 3 | Klien | Login di `/portal/login`, melihat **Beranda** dan daftar **Project** |
| 4 | Klien | Membuka detail project: informasi, ringkasan Kurva S, Gantt, tahap, dokumen BAST; mengunduh PDF Kurva S |
| 5 | Klien | Mengganti password sendiri di **Profil** |
| 6 | Pembuat akun | Reset password atau menonaktifkan akun dari tab yang sama |

## 3. Halaman

| Halaman | Isi |
| --- | --- |
| Beranda | Banner sambutan berfoto IPAL (nama klien), ringkasan jumlah project berjalan, selesai, dan perlu perhatian, lalu kartu per project: realisasi vs rencana minggu ini, status jadwal, tahap yang sedang dikerjakan, sisa hari |
| Project | Daftar project milik klien, semua status termasuk Selesai |
| Detail project | Informasi project, Ringkasan Kurva S (Konstruksi dengan planning final), Gantt, Tahap Pekerjaan, Dokumen BAST, tombol Unduh PDF Kurva S |
| Profil | Nama dan ganti password |

## 4. Aturan bisnis

| Kode | Aturan | Dijaga di |
| --- | --- | --- |
| PC-01 | Akun portal: `client_id` terisi, tanpa `employee_id`, aktif, role `Client`, dan kliennya aktif. Akun internal tidak bisa masuk `/portal`, akun portal tidak bisa masuk `/dashboard` | `User::canAccessPanel()` |
| PC-02 | Semua data portal lewat satu scope: project milik klien akun itu, kategori Konsultan atau Konstruksi. Project lain menghasilkan 404 | `ClientPortalProjectScope` |
| PC-03 | Satu klien boleh punya beberapa akun; semuanya melihat semua project klien itu | `ClientPortalProjectScope` |
| PC-04 | Akun hanya dibuat bila klien punya SO Open atau project Konsultan/Konstruksi yang berjalan | `CreateClientPortalUserService`, `ClientPortalUserGuard` |
| PC-05 | Panel `/dashboard` dan `/portal` berbagi guard `web` dan session. Membuka halaman login panel lain saat masih login dengan akun yang tidak berhak akan mengeluarkan akun itu dulu, bukan menampilkan 403 | `App\Filament\Pages\Auth\Login::mount()` |

## 5. Di kode

| Bagian | Lokasi |
| --- | --- |
| Panel | `app/Providers/Filament/ClientPanelProvider.php`, path `portal` |
| Halaman dan resource | `app/Filament/Client/` |
| Service | `app/Services/Client/` |
| Kelola akun (internal) | Tab Akun Portal di resource Klien, izin `ManagePortalUser:MsClient` |
| Kolom | `users.client_id`, lihat [ERD](../diagram/erd.md) |
| Hak akses | [hak-akses.md](../teknis/hak-akses.md) bagian Role Client |

## 6. Test

`tests/e2e/flows/portal-client/portal-client.spec.ts` (7 test): pembuatan akun dan penolakannya, reset password, project Konsultan tanpa data internal, Konstruksi (Beranda, Gantt, Kurva S, PDF, BAST), keamanan (403 ke `/dashboard`, 404 project lain, akun nonaktif memutus sesi), profil, dan layar HP 375 px. Data dari `E2ePortalClientSeeder`. Lulus 7/7 pada 16 Desember 2026.

## 7. Belum ada

- Email ke klien (sengaja tidak ada, P8).
- LKH dan Laporan Pemeliharaan untuk klien Support Service (bisa jadi penawaran terpisah, P3).
- Batas waktu tampil project Selesai (P7, sementara semua tampil).
