# Use Case per Role

**Per:** 9 Desember 2026 (HEAD `0320f1e`).
**Sumber:** `database/seeders/RoleSeeder.php` (izin per role), `app/Enums/RoleName.php`, gate di halaman Filament (`Gate::authorize`/`allows`), `app/Services/Project/ProjectIssueAccess.php`, dan penerima notifikasi di `app/Services`.

## Cara membaca

- Mermaid belum punya notasi use case UML, jadi digambar sebagai flowchart: aktor berbentuk lingkaran, use case berbentuk kapsul di dalam kotak sistem.
- Garis putus-putus berlabel `include` berarti use case itu selalu ikut terjadi (dijalankan sistem).
- Hanya akun yang terhubung ke karyawan aktif yang bisa masuk; Super Admin dikecualikan agar pemilik tidak terkunci.
- Teknis hanya melihat project, kontrak layanan, LKH, dan BAST milik perusahaannya sendiri (perusahaan penerbit SO). Role lain melihat semua perusahaan.
- Semua role juga bisa: masuk aplikasi, membuka Dashboard sesuai izinnya, mengubah Profil Saya, dan melihat Activity Log miliknya sendiri. Ini tidak diulang di tiap diagram.
- Nama izin ditulis `Aksi:Model` seperti di Filament Shield, misalnya `UpdateStageStatus:TransProjectHd`.

## 1. Ringkasan role

```mermaid
flowchart LR
    SA((Super Admin))
    AD((Admin))
    MK((Marketing))
    FI((Finance))
    TK((Teknis))
    PP((PPIC))
    SP((Supervisor))
    OP((Operator))
    JOB((Penjadwal))

    subgraph APP[Aplikasi Web Sanitra]
        U1([Kelola master data])
        U2([Kelola quotation])
        U3([Kelola invoice dan pembayaran])
        U4([Buat dan susun project])
        U5([Laporkan progres tahap])
        U6([Kelola BAST])
        U7([Kelola kontrak layanan dan periode])
        U8([Isi Lembar Kerja Harian])
        U9([Verifikasi Lembar Kerja Harian])
        U10([Catat dan selesaikan kendala])
        U11([Tutup SO manual, override tahap, kelola pengguna])
        U12([Aktifkan periode, kirim pengingat perpanjangan dan jatuh tempo invoice])
    end

    AD --- U1
    MK --- U2
    FI --- U3
    PP --- U4
    PP --- U5
    TK --- U5
    TK --- U6
    TK --- U7
    OP --- U8
    SP --- U9
    PP --- U10
    TK --- U10
    FI --- U10
    SA --- U11
    JOB --- U12
```

Super Admin memiliki semua izin, termasuk dua izin khusus (`Close:TransSalesOrderHd` dan `Override:TransProjectHd`), jadi ia dapat menjalankan semua use case di dokumen ini. **Penjadwal** adalah aktor sistem (cron Laravel), bukan role pengguna.

## 2. Super Admin

```mermaid
flowchart LR
    SA((Super Admin))
    subgraph APP[Aplikasi Web Sanitra]
        A1([Semua use case role lain])
        A2([Tutup Sales Order manual])
        A3([Override status tahap yang sudah terkunci])
        A4([Kelola pengguna dan role])
        A5([Lihat Log Error, Log Monitoring, dan semua Activity Log])
        A6([Kirim email uji dari Sales Order])
        A7([Selesaikan kendala project apa pun])
        S1([Batalkan project yang masih berjalan])
        S2([Hitung ulang progres, cek termin siap ditagih])
    end
    SA --- A1
    SA --- A2
    SA --- A3
    SA --- A4
    SA --- A5
    SA --- A6
    SA --- A7
    A2 -. include .-> S1
    A3 -. include .-> S2
```

- **Tutup SO** hanya saat SO Berjalan dan tidak ada invoice Belum Dibayar. Statusnya mengikuti project: Selesai bila project sudah Selesai, selain itu Dibatalkan; project yang masih Berjalan atau Terkendala ikut Dibatalkan.
- **Override** wajib alasan. Untuk Konstruksi hanya boleh antara belum selesai dan selesai.

## 3. Admin

```mermaid
flowchart LR
    AD((Admin))
    subgraph APP[Aplikasi Web Sanitra - Master Data]
        B1([Kelola Perusahaan])
        B2([Kelola Karyawan dan dokumennya])
        B3([Kelola Klien, kontak, dan dokumennya])
        B4([Kelola Rekening Bank])
        B5([Kelola Unit, Kategori Item, Item dan satuannya])
        B6([Kelola Tipe Project dan Tahap Pekerjaan])
        B7([Kelola Template Termin])
        B8([Kelola Daftar Pekerjaan IPAL dan lihat Tampilan LKH])
        B9([Import master dari Excel])
        B10([Lihat daftar Status])
        S1([Unduh template Excel])
    end
    AD --- B1
    AD --- B2
    AD --- B3
    AD --- B4
    AD --- B5
    AD --- B6
    AD --- B7
    AD --- B8
    AD --- B9
    AD --- B10
    B9 -. include .-> S1
```

- Tahap Pekerjaan dikelola di halaman Tipe Project (subtahap untuk Konstruksi). Alur Kerja (`category`) terkunci setelah tipe dipakai.
- Kelola = buat, ubah, hapus, dan pulihkan (soft delete).

## 4. Marketing

```mermaid
flowchart LR
    MK((Marketing))
    JOB((Penjadwal))
    subgraph APP[Aplikasi Web Sanitra]
        C1([Buat dan ubah quotation Draft])
        C2([Atur item dan termin quotation])
        C3([Pakai Template Termin])
        C4([Kirim quotation])
        C5([Revisi quotation Terkirim])
        C6([Setujui quotation])
        C7([Tolak quotation])
        C8([Unduh PDF quotation])
        C9([Lihat Sales Order, ubah catatan SO])
        C10([Kelola Klien])
        C11([Lihat project, BAST, kontrak layanan])
        C12([Terima email pengingat perpanjangan kontrak])
        S1([Buat Sales Order otomatis])
    end
    MK --- C1
    MK --- C2
    MK --- C3
    MK --- C4
    MK --- C5
    MK --- C6
    MK --- C7
    MK --- C8
    MK --- C9
    MK --- C10
    MK --- C11
    JOB --- C12
    MK --- C12
    C6 -. include .-> S1
```

- Marketing juga melihat Item, Kategori Item, Tipe Project, Tahap Pekerjaan, dan Template Termin (baca saja), serta widget statistik Marketing.

## 5. Finance

```mermaid
flowchart LR
    FI((Finance))
    subgraph APP[Aplikasi Web Sanitra]
        D1([Terima email termin Siap Ditagih])
        D2([Buat invoice dari termin Siap Ditagih])
        D3([Batalkan invoice Belum Dibayar])
        D4([Unduh PDF invoice])
        D5([Catat pembayaran dan bukti])
        D6([Konfirmasi pembayaran])
        D7([Tolak pembayaran])
        D8([Unduh kwitansi])
        D9([Catat kendala tunggakan Support Service])
        D10([Selesaikan kendala yang ia catat])
        D11([Lihat quotation, SO, project, BAST, kontrak])
        D12([Terima email harian invoice mendekati atau lewat jatuh tempo])
        S1([Tandai termin dan invoice Lunas])
        S2([Selesaikan project dan tutup SO bila semua lunas])
        S3([Tangguhkan layanan: project Terkendala])
    end
    FI --- D1
    FI --- D2
    FI --- D3
    FI --- D4
    FI --- D5
    FI --- D6
    FI --- D7
    FI --- D8
    FI --- D9
    FI --- D10
    FI --- D11
    FI --- D12
    JOB2((Penjadwal)) --- D12
    D6 -. include .-> S1
    S1 -. include .-> S2
    D9 -. include .-> S3
```

- Finance juga mengubah catatan SO, melihat Rekening Bank dan Klien, serta widget statistik Finance.

## 6. Teknis

```mermaid
flowchart LR
    TK((Teknis))
    subgraph APP[Aplikasi Web Sanitra]
        E1([Ubah status tahap Konsultan])
        E2([Centang dan batal centang tahap Konstruksi])
        E3([Catat kendala project])
        E4([Buat BAST Dengan Pemeriksaan atau Langsung,<br/>isi butir Ya/Tidak, ubah, hapus sebelum Ditandatangani])
        E5([Unggah BAST bertanda tangan])
        E6([Unduh PDF BAST])
        E7([Buat dan ubah kontrak layanan<br/>lama kontrak mengikuti termin SO])
        E8([Kelola operator kontrak dari perusahaan project])
        E9([Cetak Laporan Pemeliharaan])
        E10([Tutup periode layanan])
        E11([Lihat Lembar Kerja Harian])
        E12([Selesaikan kendala lapangan Support Service yang ia catat])
        E13([Terima email project baru])
        E14([Pantau Kepatuhan LKH di dashboard])
        S1([Hitung ulang progres, cek termin Siap Ditagih])
        S2([Buat periode bulanan dan aktifkan periode berjalan])
    end
    TK --- E1
    TK --- E2
    TK --- E3
    TK --- E4
    TK --- E5
    TK --- E6
    TK --- E7
    TK --- E8
    TK --- E9
    TK --- E10
    TK --- E11
    TK --- E12
    TK --- E13
    TK --- E14
    E1 -. include .-> S1
    E2 -. include .-> S1
    E7 -. include .-> S2
    E10 -. include .-> S1
```

## 7. PPIC

```mermaid
flowchart LR
    PP((PPIC))
    subgraph APP[Aplikasi Web Sanitra]
        F1([Buat project dari Sales Order])
        F2([Ubah data project])
        F3([Susun tahap Konsultan: tambah, hapus, bobot, urutan])
        F4([Susun planning Konstruksi])
        F5([Unduh, import, salin planning])
        F6([Finalisasi planning])
        F7([Buat revisi planning])
        F8([Ubah status atau centang tahap])
        F9([Catat dan selesaikan kendala Konsultan/Konstruksi])
        F10([Lihat Kurva S, Gantt, unduh PDF Kurva S])
        F11([Terima email project baru])
        S1([Salin tahap dari Tahap Pekerjaan tipe project])
        S2([Buat tahap pelaksanaan dari planning])
    end
    PP --- F1
    PP --- F2
    PP --- F3
    PP --- F4
    PP --- F5
    PP --- F6
    PP --- F7
    PP --- F8
    PP --- F9
    PP --- F10
    PP --- F11
    F1 -. include .-> S1
    F6 -. include .-> S2
```

- Untuk project Konsultan, tahap langsung disalin saat project dibuat. Untuk Konstruksi, yang disalin adalah planning Draft; tahap pelaksanaan baru dibuat saat finalisasi. Project Support Service tidak punya tahap.

## 8. Supervisor

```mermaid
flowchart LR
    SP((Supervisor))
    subgraph APP[Aplikasi Web Sanitra]
        G1([Lihat daftar LKH Dikirim])
        G2([Verifikasi LKH])
        G3([Tolak LKH dengan alasan])
        G4([Lihat kontrak layanan dan project])
        G5([Lihat Daftar Pekerjaan IPAL dan Tampilan LKH])
        G6([Pantau Kepatuhan LKH di dashboard])
    end
    SP --- G1
    SP --- G2
    SP --- G3
    SP --- G4
    SP --- G5
    SP --- G6
```

Kepatuhan LKH menampilkan hari layanan tanpa LKH, LKH yang masih Draft, dan LKH yang menunggu verifikasi.

## 9. Operator (tampilan HP)

```mermaid
flowchart LR
    OP((Operator))
    subgraph APP[Aplikasi Web Sanitra - Isi LKH]
        H1([Pilih kontrak, mulai LKH hari ini])
        H2([Isi kondisi N/K/R dan status S/B per pekerjaan,<br/>keterangan per baris])
        H3([Isi Semua Normal dan Sudah])
        H4([Tambah Pekerjaan Lain])
        H5([Unggah foto atau hasil lab])
        H6([Simpan sementara])
        H7([Kirim LKH])
        H8([Perbaiki LKH yang ditolak])
        H9([Lihat riwayat LKH])
        S1([Salin Daftar Pekerjaan IPAL ke LKH])
        S2([Validasi kelengkapan dan keterangan K/R])
    end
    OP --- H1
    OP --- H2
    OP --- H3
    OP --- H4
    OP --- H5
    OP --- H6
    OP --- H7
    OP --- H8
    OP --- H9
    H1 -. include .-> S1
    H7 -. include .-> S2
```

- LKH hanya bisa diisi pada tanggal hari itu. Draft yang tanggalnya sudah lewat terkunci; LKH Ditolak tetap bisa diperbaiki.
- Legenda di halaman: N = Normal, K = Kurang, R = Rusak (kondisi); S = Sudah, B = Belum (status). Keterangan wajib untuk K dan R.

## 9a. Klien (Portal Client, `/portal`)

```mermaid
flowchart LR
    KL((Klien))
    subgraph PORTAL[Portal Client]
        C1([Lihat Beranda: ringkasan dan kartu project])
        C2([Lihat project Konsultan dan Konstruksi miliknya])
        C3([Lihat Kurva S, Gantt, tahap, dokumen BAST])
        C4([Unduh PDF Kurva S])
        C5([Ubah nama dan password])
    end
    KL --- C1 & C2 & C3 & C4 & C5
```

Hanya-baca. Akun dibuat Marketing, PPIC, Admin, atau Super Admin dari tab Akun Portal di halaman Klien. Rincian: [portal-client.md](../modul/portal-client.md).

## 10. Matriks izin

Isi matriks diambil langsung dari `RoleSeeder`. ✓ = punya izin; kosong = tidak. Super Admin punya semua izin.

| Area / izin | Admin | Marketing | Finance | Teknis | PPIC | Supervisor | Operator |
| --- | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Master data (kelola) | ✓ | Klien | | | | | |
| Master data (lihat) | ✓ | Item, Tipe, Template Termin | Rekening, Klien | Tipe, Klien, Daftar IPAL | Tipe, Klien | Daftar IPAL | |
| Import master | ✓ | | | | | | |
| Quotation: buat, ubah, hapus, kirim, revisi, setujui, tolak | | ✓ | lihat | | | | |
| Sales Order: lihat, ubah catatan | | ✓ | ✓ | lihat | lihat | | |
| Invoice: buat, ubah, batalkan | | | ✓ | | | | |
| Pembayaran: catat, konfirmasi, tolak | | | ✓ | | | | |
| Project: lihat | | ✓ | ✓ | ✓ | ✓ | ✓ | |
| Project: buat, ubah | | | | | ✓ | | |
| `ManageStages` (tahap Konsultan) | | | | | ✓ | | |
| `ManagePlanning` (planning Konstruksi) | | | | | ✓ | | |
| `UpdateStageStatus` (ubah status / centang) | | | | ✓ | ✓ | | |
| `CreateIssue` / `ResolveIssue` (Konsultan, Konstruksi) | | | | catat | catat, selesaikan | | |
| Kendala Support Service | | | catat, selesaikan miliknya | catat, selesaikan miliknya | | | |
| Template BAST dan butir | ✓ | | | lihat | | | |
| BAST: buat, ubah, isi butir, hapus, unggah bertanda tangan | | lihat | lihat | ✓ | lihat | | |
| Akun Portal Client (`ManagePortalUser:MsClient`) | ✓ | ✓ | | | ✓ | | |
| Kontrak layanan: buat, ubah, tutup periode | | lihat | lihat | ✓ | lihat | lihat | |
| LKH: lihat | | | | ✓ | | ✓ | ✓ |
| LKH: isi (`Fill`) | | | | | | | ✓ |
| LKH: verifikasi/tolak (`Verify`) | | | | | | ✓ | |

Catatan: kolom Teknis berlaku untuk data perusahaannya sendiri saja. Kendala Support Service tidak memakai izin `CreateIssue`/`ResolveIssue`. Aturannya di `ProjectIssueAccess`: hanya Finance atau Teknis yang mencatat, dan hanya role yang sama dengan pencatatnya yang menyelesaikan (Super Admin selalu boleh).
