# Portal Client (monitoring progres untuk klien)

Dirancang 12 Desember 2026 bersama pemilik project, sebagai bahan penawaran tambahan kedua. **Sedang dikerjakan** (task 01–09 selesai di kode 15 Desember 2026, branch `feat/penawaran-tambahan-2`); daftar dan log progres di §8. Pasangannya: [migrasi-data-lama/](../migrasi-data-lama/README.md).

## 1. Latar belakang

Klien Konsultan dan Konstruksi ingin memantau progres pekerjaannya sendiri, terutama Gantt dan Kurva S, tanpa menunggu laporan dari Sanitra. Portal ini hanya untuk melihat: klien tidak bisa mengubah apa pun.

## 2. Keputusan

| No | Keputusan | Alasan |
| --- | --- | --- |
| P1 | Panel Filament baru `client` di alamat `/portal`, terpisah dari panel internal `/dashboard`. | Menu, widget, dan resource internal tidak ikut terlihat walaupun ada izin yang terlewat. Login dan tampilannya juga bisa dibuat sederhana untuk klien. |
| P2 | Login tetap wajib, dengan role baru `Client`. | Data project dan nilai kontrak bukan data publik. |
| P3 | Hanya project **Konsultan** dan **Konstruksi**. Support Service tidak masuk. | Permintaan klien hanya untuk monitoring progres. LKH dan Laporan Pemeliharaan untuk klien bisa jadi penawaran terpisah. |
| P4 | Akun dibuat oleh **Marketing atau PPIC** (Admin dan Super Admin juga boleh) dari relation manager **Akun Portal** di halaman Klien. | Dua role ini yang paling dekat dengan klien dan project. |
| P5 | Akun hanya bisa dibuat bila klien punya **SO berstatus Open atau project Konsultan/Konstruksi yang sedang berjalan**. | Portal baru berguna setelah pekerjaan berjalan. |
| P6 | Satu klien boleh punya beberapa akun. Setiap akun melihat **semua project milik kliennya** dan hanya itu. | Keputusan 12 Desember. |
| P7 | Project yang sudah **Selesai tetap terlihat** untuk sementara. | Keputusan 12 Desember; bisa dibatasi nanti, misalnya hanya 6 bulan setelah selesai. |
| P8 | Tidak ada email ke klien. Password diberikan langsung oleh Marketing/PPIC dan klien bisa menggantinya sendiri di portal. | Sejalan dengan keputusan 10 Desember: aplikasi tidak mengirim email ke klien. |
| P9 | UAT Portal Client **digabung dalam satu file UAT** bersama Migrasi Data Lama dan modul yang sudah ada. | Keputusan 12 Desember. |

## 3. Perubahan data

### 3.1 `users`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `client_id` | FK `ms_client`, nullable, index | Terisi hanya untuk akun portal. Akun internal tetap memakai `employee_id`. Satu user tidak boleh punya keduanya. |
| `active` | boolean, bawaan `true` | Untuk menonaktifkan akun portal tanpa menghapusnya. Akun internal tetap dinonaktifkan lewat karyawan. |

Enum `RoleName` mendapat `Client = 'Client'`. Role ini tidak diberi permission apa pun di panel `dashboard`.

### 3.2 Aturan masuk panel (`User::canAccessPanel`)

| Panel | Boleh masuk bila |
| --- | --- |
| `dashboard` | Aturan sekarang **dan** `client_id` kosong. Akun portal ditolak walaupun tahu alamatnya. |
| `client` | `client_id` terisi, `active` = true, role `Client`, dan klien masih aktif di master. |

Aturan saat ini yang menolak user tanpa karyawan harus diubah hati-hati: pengecualian hanya untuk panel `client`. Di semua tempat yang membaca `auth()->user()->employee`, pastikan akun portal tidak pernah lewat di sana.

## 4. Isi portal

Semua query di panel `client` difilter `client_id = user.client_id` dan kategori project Konsultan/Konstruksi, lewat satu scope yang dipakai di semua halaman. Akses ke ID project milik klien lain lewat URL harus menghasilkan 404.

| Halaman | Isi |
| --- | --- |
| Beranda | Kartu per project: nama, kode, tipe, status, progres (%), tanggal mulai dan selesai, penanda terlambat untuk Konstruksi. |
| Daftar Project | Tabel project klien, bisa dicari dan difilter status. Tanpa aksi selain Lihat. |
| Detail Project, Konsultan | Info project dan daftar tahap: nama, bobot, status, tanggal selesai. |
| Detail Project, Konstruksi | Info project, **Gantt**, **Kurva S** (rencana vs realisasi), dan daftar tahap dengan sub-pekerjaan. Memakai `BuildStageGanttService` dan `BuildProjectSCurveService` yang sudah ada, jadi angkanya sama dengan yang dilihat tim internal. Tombol unduh PDF Kurva S memakai `ProjectSCurvePdfDataService`. |
| Dokumen | BAST berstatus **Signed** milik project itu, bisa diunduh lewat tautan bertanda tangan `/berkas?path=` yang sudah ada. |
| Profil | Ganti nama dan password. |

**Tidak ditampilkan:** kendala (sering berisi catatan internal), log monitoring, catatan internal project, nama PIC internal selain nama tampilan, dan semua data keuangan, kecuali keputusan pertanyaan Q1 di bawah berkata lain.

Tampilan harus enak dibuka di HP: kartu bertumpuk, Gantt bisa digeser ke samping.

## 5. Relation manager Akun Portal (panel dashboard)

Di `MsClientResource`, tab baru **Akun Portal**:

- Kolom: nama, email, aktif, tanggal dibuat.
- Aksi:
  - **Buat Akun**: nama, email, password awal. Ditolak dengan pesan jelas bila syarat P5 tidak terpenuhi.
  - **Reset Password**: Marketing/PPIC mengisi password baru.
  - **Nonaktifkan / Aktifkan**.
- Hak akses: permission Shield untuk Marketing, PPIC, Admin, Super Admin. Aturannya di service `App\Services\Client\CreateClientPortalUserService`, bukan di halaman.
- Log aktivitas mencatat pembuatan, reset, dan perubahan status akun.

## 6. Test E2E (Playwright)

1. Marketing membuat akun portal untuk klien yang punya project berjalan; ditolak untuk klien tanpa SO/project.
2. Akun portal login di `/portal`, melihat project kliennya, membuka Gantt dan Kurva S Konstruksi.
3. Akun portal **tidak bisa** masuk `/dashboard`.
4. Akun portal **tidak bisa** membuka project klien lain lewat URL (404) dan tidak melihat project Support Service.
5. Akun yang dinonaktifkan langsung ditolak, termasuk sesi yang masih terbuka.
6. Akun internal tidak bisa masuk `/portal`.

## 7. Perkiraan kerja

| Bagian | Hari |
| --- | --- |
| Migration `users`, role, aturan masuk panel, scope data | 1 |
| Panel `client`: login, beranda, daftar dan detail project | 1,5 |
| Gantt, Kurva S, dan unduhan dokumen di portal | 1 |
| Relation manager Akun Portal dan service-nya | 0,5 |
| Test E2E keamanan dan alur, perbaikan | 1 |
| **Total** | **5 hari kerja** |

## 8. Daftar task

Dipecah 15 Desember 2026. Kerjakan berurutan: 01–02 adalah pagar keamanan dan harus selesai sebelum halaman portal dibuat; 04 didahulukan agar 05–09 bisa diuji dengan akun sungguhan. Setiap task bisa diuji sendiri. Aturan umum di [task/README.md](../README.md) berlaku: tanpa PHPUnit, E2E hanya Playwright, `migrate` dijalankan pemilik project.

| No | File | Isi | Rujukan | Hari | Status |
| --- | --- | --- | --- | --- | --- |
| 01 | [01-struktur-data.md](01-struktur-data.md) | Kolom `users.client_id`, `users.active`, role `Client`, relasi model | §3.1, P2, P6 | 0,5 | Selesai di kode, menunggu migrate |
| 02 | [02-akses-dan-scope.md](02-akses-dan-scope.md) | `canAccessPanel` per panel, `ClientPortalProjectScope`, audit pemakaian `employee` | §3.2, §4, P1, P3, P7 | 0,5 | Selesai di kode, menunggu migrate |
| 03 | [03-panel-portal.md](03-panel-portal.md) | Panel Filament `client` di `/portal`: login, tampilan HP, navigasi | P1, P2, Q3 | 0,5 | Selesai di kode, menunggu migrate |
| 04 | [04-akun-portal.md](04-akun-portal.md) | Service dan relation manager Akun Portal di halaman Klien, permission | §5, P4, P5, P8 | 0,5 | Selesai di kode, menunggu migrate |
| 05 | [05-beranda-daftar-project.md](05-beranda-daftar-project.md) | Beranda kartu project dan Daftar Project | §4, P3, P6, P7 | 0,5 | Selesai di kode, menunggu migrate |
| 06 | [06-detail-konsultan.md](06-detail-konsultan.md) | Halaman Lihat project, bagian Konsultan, 404 untuk project lain | §4, Q1, Q2 | 0,5 | Selesai di kode, menunggu migrate |
| 07 | [07-detail-konstruksi.md](07-detail-konstruksi.md) | Gantt, Kurva S, PDF Kurva S, tahap bertingkat | §4, Q1 | 1 | Selesai di kode, menunggu migrate |
| 08 | [08-dokumen-bast.md](08-dokumen-bast.md) | Unduh BAST Signed lewat `/berkas?path=` | §4 | 0,25 | Selesai di kode, menunggu migrate |
| 09 | [09-profil.md](09-profil.md) | Ganti nama dan password | §4, P8 | 0,25 | Selesai di kode, menunggu migrate |
| 10 | [10-testing-e2e.md](10-testing-e2e.md) | E2E akun, alur, keamanan, regresi | §6 | 1 | Selesai: 7/7 portal, Chromium penuh hijau; WebKit belum terpasang |
| 11 | [11-uat-penutup.md](11-uat-penutup.md) | Skenario di file UAT gabungan, keputusan Q1–Q3, docs modul | P9, §9 | — | Belum |

Total 5,5 hari, sedikit di atas perkiraan §7 karena profil dan dokumen BAST dihitung terpisah. Migration task 01 mengikuti [database.md §6](../../teknis/database.md): dilebur ke file create bila perapian migration (branch `refactor/optimize-code`, di-merge ke `main` 16 Desember 2026) sudah di-merge dan semua database akan dibuat ulang, selain itu migration baru.

### Log progres

| Tanggal | Yang selesai | Catatan |
| --- | --- | --- |
| 15 Des 2026 | Task 01–09 ditulis di branch `feat/penawaran-tambahan-2` dan dicek manual di server SQLite sementara (`tests/e2e/start-server.sh` + `DemoKonstruksiSeeder`): login portal, beranda, detail Konstruksi (Gantt, Kurva S), PDF portal tanpa kendala, 404/403, profil, Buat Akun oleh Marketing, nonaktif saat sesi terbuka | Rincian di bagian "Hasil" tiap task. Belum: project Konsultan, BAST Signed, layar 375×812 (task 10) |
| 15 Des 2026 | `main` (perapian migration) di-merge ke branch ini tanpa konflik. Task 10: seeder `E2ePortalClientSeeder`, spec `flows/portal-client/portal-client.spec.ts` 7/7 lulus; run penuh 156 lulus di Chromium | 9 test WebKit gagal karena browser WebKit belum terpasang. Rincian di [10-testing-e2e.md](10-testing-e2e.md) |
| 16 Des 2026 | Di-merge ke `main` (44be018) dan dideploy ke staging. Di staging dijalankan `migrate` (hanya migration Portal Client yang pending), `RoleSeeder`, `filament:assets`, dan `optimize:clear`. Dibuat 2 akun portal uji untuk klien dengan project Konstruksi yang statusnya Berjalan: `portal.klien1@example.test` (PRO/26/08/0002) dan `portal.klien2@example.test` (PRO/26/12/0004). Password sama dengan akun uji di `UserSeeder` | Diuji di staging: beranda, detail project, Kurva S, Gantt, PDF Kurva S, layar 375 px tanpa scroll samping, project klien lain 404, `/dashboard` 403. Log server bersih |

**Yang masih menunggu (per 16 Des 2026):**

1. Pemilik project: `php artisan migrate` dan `php artisan db:seed --class=RoleSeeder` di MySQL lokal. Sebelum itu halaman Klien dan Pengguna di lokal error karena `users.client_id` belum ada.
2. Opsional: `npx playwright install webkit` supaya project `webkit-super-admin` ikut jalan.

## 9. Pertanyaan terbuka

| No | Pertanyaan | Usulan |
| --- | --- | --- |
| Q1 | Apakah klien boleh melihat termin, invoice, dan status bayar? | Tidak di tahap ini. Bisa ditambah nanti sebagai tab terpisah. |
| Q2 | Apakah nama dan foto PIC/teknisi Sanitra boleh terlihat klien? | Hanya nama PIC project. |
| Q3 | Perlukah portal berbahasa Inggris untuk klien tertentu? | Tidak, Bahasa Indonesia saja. |
