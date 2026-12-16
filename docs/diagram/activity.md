# Activity Diagram Alur Bisnis

**Per:** 9 Desember 2026 (HEAD `0320f1e`).
**Sumber:** `app/Services` (urutan langkah, syarat, dan pesan penolakan), `routes/console.php` (jadwal otomatis), `app/Services/Project/ProjectIssueAccess.php`.

## Cara membaca

- Digambar sebagai flowchart Mermaid. Pelaku ditulis di awal kotak dalam kurung siku: **[Marketing]**, **[Finance]**, **[PPIC]**, **[Teknis]**, **[Operator]**, **[Supervisor]**, **[Klien]**, **[Sistem]** (otomatis saat aksi disimpan), **[Penjadwal]** (cron harian).
- Belah ketupat = keputusan. Kotak bergaris tebal = status yang berubah.
- Pesan penolakan dalam tanda kutip adalah pesan asli aplikasi.

## 1. Alur umum (semua tipe project)

### 1a. Quotation sampai project

```mermaid
flowchart TD
    start([Mulai]) --> q1["[Marketing] Buat quotation Draft:<br/>klien, tipe project, item, termin"]
    q1 --> q2{"Item ada dan<br/>total termin 100%?"}
    q2 -- Tidak --> q1
    q2 -- Ya --> q3["[Marketing] Kirim quotation<br/>status: Dikirim"]
    q3 --> q4{"[Klien] Keputusan"}
    q4 -- Minta revisi --> q5["[Marketing] Revisi<br/>status kembali Draft"] --> q1
    q4 -- Tolak --> q6["[Marketing] Tolak<br/>status: Ditolak"] --> stopx([Selesai, tanpa SO])
    q4 -- Setuju --> q7["[Marketing] Setujui<br/>status: Disetujui"]
    q7 --> so["[Sistem] Sales Order dibuat: Berjalan<br/>item disalin, termin: Menunggu"]
    so --> p1["[PPIC] Buat project dari SO<br/>status project: Berjalan"]
    p1 --> tipe{"Alur Kerja<br/>tipe project"}
    tipe -- Konsultan --> k1[["Alur Konsultan §2"]]
    tipe -- Konstruksi --> k2[["Alur Konstruksi §3"]]
    tipe -- Support Service --> k3[["Alur Support Service §4"]]
    k1 --> ready(["Termin Siap Ditagih:<br/>lanjut §1b"])
    k2 --> ready
    k3 --> ready
```

### 1b. Penagihan sampai selesai

```mermaid
flowchart TD
    ready(["[Sistem] Termin Siap Ditagih<br/>email ke Finance"]) --> i1["[Finance] Buat invoice dari termin Siap Ditagih<br/>invoice: Belum Dibayar, termin: Sudah Ditagih"]
    i1 --> i2["[Finance] Catat pembayaran sebesar total invoice<br/>pembayaran: Menunggu Verifikasi"]
    i2 --> i3{"[Finance] Pembayaran valid?"}
    i3 -- Tidak --> i4["[Finance] Tolak pembayaran<br/>alasan wajib"] --> i5{"Tagih ulang<br/>atau batalkan invoice?"}
    i5 -- Catat ulang --> i2
    i5 -- Batalkan --> i6["[Finance] Batalkan invoice<br/>termin kembali Siap Ditagih"] --> i1
    i3 -- Ya --> i7["[Finance] Konfirmasi<br/>pembayaran Terkonfirmasi, invoice dan termin Lunas"]
    i7 --> c1{"Progres project 100%?"}
    c1 -- Belum --> back(["Lanjut pekerjaan,<br/>termin berikutnya"])
    c1 -- Ya --> c2["[Sistem] Project: Selesai"]
    c2 --> c3{"Semua termin SO Lunas?"}
    c3 -- Belum --> back
    c3 -- Ya --> c4["[Sistem] SO: Selesai<br/>alasan penutupan: Selesai"] --> stop([Selesai])
```

Catatan:

- SO hanya bisa dibuat dari quotation Dikirim yang tanggalnya sudah tiba, dan satu quotation hanya punya satu SO.
- Project hanya dibuat sekali dari SO Berjalan. PIC harus karyawan aktif dari perusahaan penerbit.
- Invoice hanya untuk SO Berjalan; satu invoice boleh berisi beberapa termin Siap Ditagih. PPN invoice dihitung proporsional, invoice terakhir mengambil sisa PPN.
- Invoice yang masih punya pembayaran Menunggu Verifikasi tidak bisa dibatalkan: "Tolak pembayaran yang menunggu verifikasi sebelum membatalkan invoice."
- Jalur keluar manual: **[Super Admin] Tutup SO** (SO Berjalan, tanpa invoice Belum Dibayar). Project yang masih Berjalan/Terkendala menjadi Dibatalkan, dan kontrak Support Service yang masih Aktif ikut Berakhir.
- **[Penjadwal 07:00]** mengirim satu email ringkasan ke Finance berisi invoice Belum Dibayar yang jatuh tempo dalam 3 hari atau sudah lewat; tidak dikirim bila kosong.
- Progres project tidak boleh turun di bawah threshold termin yang sudah Lunas, termasuk lewat override: "Termin dengan progres X% sudah lunas, sehingga progres project tidak boleh turun di bawah X% …" Seluruh perubahan dibatalkan.

## 2. Konsultan

### 2a. Tahap dan progres

```mermaid
flowchart TD
    a0([SO Berjalan]) --> a1["[PPIC] Buat project"]
    a1 --> a2["[Sistem] Salin Tahap Pekerjaan tipe project<br/>tahap: Belum Dimulai"]
    a2 --> a3["[Sistem] Cek termin dengan progres 0%<br/>termin ber-threshold 0 langsung Siap Ditagih"]
    a3 --> a4{"[PPIC] Struktur tahap<br/>perlu diubah?"}
    a4 -- Ya --> a5["[PPIC] Tambah, hapus, ubah bobot, ubah urutan<br/>total bobot wajib 100%<br/>ditolak bila sudah ada termin ditagih"]
    a5 --> a8
    a4 -- Tidak --> a8
    a8["[Teknis/PPIC] Ubah status tahap:<br/>Belum Dimulai, Sedang Dikerjakan, Terkendala, Selesai<br/>catatan wajib bila Terkendala atau mundur"]
    a8 --> a11["[Sistem] Catat monitoring<br/>progres = jumlah bobot tahap Selesai"]
    a11 --> a12{"Progres >= threshold<br/>termin Menunggu?"}
    a12 -- Ya --> a13["[Sistem] Termin Siap Ditagih<br/>lanjut Penagihan §1b"] --> a15
    a12 -- Tidak --> a15{"Semua tahap Selesai?"}
    a15 -- Belum --> a8
    a15 -- Ya --> a16["[Sistem] Project Selesai<br/>SO Selesai bila semua termin Lunas"] --> a17([Selesai])
```

### 2b. Kendala (berlaku juga untuk Konstruksi)

```mermaid
flowchart LR
    k0["[Teknis/PPIC] Catat kendala<br/>(boleh berlampiran)"] --> k1["[Sistem] Project Terkendala<br/>tahap tidak bisa diubah"]
    k1 --> k2["[PPIC] Selesaikan kendala<br/>catatan penyelesaian wajib"]
    k2 --> k3{"Masih ada kendala<br/>terbuka?"}
    k3 -- Ya --> k1
    k3 -- Tidak --> k4["[Sistem] Project<br/>kembali Berjalan"]
    k4 --> k5{"Progres sudah 100%?"}
    k5 -- Ya --> k6["[Sistem] Project Selesai<br/>SO Selesai bila semua termin Lunas"]
```

Catatan:

- Saat invoice dibuat, tahap yang sudah Selesai dikunci (`editable = false`): "Tahap sudah ditagih dan terkunci." Kunci dibuka lagi bila semua invoice project dibatalkan.
- Termin yang sudah Siap Ditagih tidak mundur walau progres turun.
- Tanggal mulai/selesai tahap yang kosong terisi otomatis saat status menjadi Sedang Dikerjakan/Selesai.
- Tahap terkunci hanya bisa diubah lewat **[Super Admin] Override** dengan alasan.
- Mundur status, batal centang, override, atau finalisasi revisi planning ditolak bila membuat progres turun di bawah threshold termin yang sudah Lunas.

## 3. Konstruksi

### 3a. Planning sampai Final

```mermaid
flowchart TD
    b0([SO Berjalan]) --> b1["[PPIC] Buat project"]
    b1 --> b2["[Sistem] Buat planning versi 1: Draft<br/>disalin dari Tahap Pekerjaan (dengan subtahap)"]
    b2 --> b3["[PPIC] Susun planning: tambah, ubah, hapus, urutkan,<br/>isi tanggal, catatan; atau unduh/import Excel,<br/>atau salin dari project Konstruksi lain"]
    b3 --> b4["[PPIC] Finalisasi planning"]
    b4 --> b5{"Bobot tahap induk 100%,<br/>semua tahap bertanggal,<br/>tanggal di dalam periode project?"}
    b5 -- Tidak --> b6["Ditolak dengan daftar masalah,<br/>mis. 'Tahap 1–11 belum punya tanggal.'"] --> b3
    b5 -- Ya --> b7["[Sistem] Planning: Final<br/>tahap pelaksanaan dibuat dari planning<br/>status: Belum Dimulai"]
    b7 --> b8(["Lanjut pelaksanaan §3b<br/>Kurva S dan Gantt tersedia"])
```

### 3b. Pelaksanaan dan revisi planning

```mermaid
flowchart TD
    c0(["Planning Final"]) --> b8["[Teknis/PPIC] Centang tahap atau subtahap Selesai<br/>tanggal selesai tidak boleh di masa depan"]
    b8 --> b9["[Sistem] Tahap induk ikut Selesai bila semua subtahap Selesai<br/>progres = bobot efektif tahap Selesai"]
    b9 --> b11{"Progres >= threshold<br/>termin Menunggu?"}
    b11 -- Ya --> b12["[Sistem] Termin Siap Ditagih<br/>lanjut Penagihan §1b"] --> b14
    b11 -- Tidak --> b14{"Jadwal perlu direvisi?"}
    b14 -- Ya --> b15["[PPIC] Buat revisi planning (alasan wajib),<br/>ubah, lalu finalisasi"]
    b15 --> b17{"Tahap Selesai/ditagih dihapus,<br/>atau bobot ditagih diubah?"}
    b17 -- Ya --> b18["Ditolak"] --> b15
    b17 -- Tidak --> b19["[Sistem] Tahap pelaksanaan disesuaikan,<br/>progres dihitung ulang"] --> b8
    b14 -- Tidak --> b20{"Progres 100%?"}
    b20 -- Belum --> b8
    b20 -- Ya --> b21["[Sistem] Project Selesai<br/>SO Selesai bila semua termin Lunas"] --> b22([Selesai])
```

Catatan:

- Project Konstruksi memakai **centang**, bukan Ubah Status: "Project Konstruksi memakai centang tahap, bukan ubah status." Batal centang wajib alasan.
- Tahap induk tidak bisa dicentang langsung: "Tahap ini dihitung otomatis dari sub-pekerjaannya. Centang sub-pekerjaannya."
- Kurva S membutuhkan planning Final ("Kurva S membutuhkan planning final."). Rencana dibagi rata sepanjang durasi tiap tahap.
- Kendala sama dengan Konsultan (§2b).
- Kurva S, Gantt, dan unduh PDF Kurva S bisa dibuka semua role yang bisa melihat project, setelah planning Final.

## 4. Support Service

### 4a. Kontrak dan periode

```mermaid
flowchart TD
    c0([Mulai]) --> c1["[Marketing] Quotation Support Service<br/>Pakai Template: 12 termin bulanan, threshold 0"]
    c1 --> c2[["Kirim, setujui, SO dibuat (§1a)"]]
    c2 --> c3["[PPIC] Buat project<br/>tanpa tahap"]
    c3 --> c4["[Teknis] Buat kontrak layanan:<br/>lokasi, Full/Half Service, mulai tanggal 1,<br/>lama kontrak terkunci = jumlah termin bulanan SO,<br/>akhir = akhir bulan, satu operator utama dan supervisor<br/>dari perusahaan project"]
    c4 --> c5{"Lama kontrak minimal 12 bulan<br/>dan sama dengan jumlah termin SO?<br/>Half Service minimal 1 hari?"}
    c5 -- Tidak --> c4
    c5 -- Ya --> c6["[Sistem] Kontrak Aktif<br/>periode bulanan dibuat: Terjadwal,<br/>tiap periode terhubung ke satu termin"]
    c6 --> c7["[Sistem / Penjadwal 00:10] Periode yang sudah dimulai: Berjalan<br/>termin periode itu: Siap Ditagih (tagih di awal)"]
    c7 --> c8[["Penagihan §1b (Finance)"]]
    c7 --> c9[["LKH harian §4b"]]
    c9 --> c10[["Tutup periode §4c"]]
    c10 --> c11{"Semua periode Ditutup?"}
    c11 -- Belum --> c7
    c11 -- Ya --> c12["[Sistem] Kontrak: Berakhir<br/>project: Selesai<br/>SO Selesai bila semua termin Lunas"] --> c13([Selesai])
```

### 4b. Lembar Kerja Harian (setiap hari layanan)

```mermaid
flowchart TD
    d1["[Operator, HP] Isi LKH:<br/>pilih kontrak (tanggal = hari ini)"]
    d1 --> d2{"Tanggal hari ini (tidak mundur/maju),<br/>hari layanan, operator bertugas,<br/>project tidak Terkendala?"}
    d2 -- Tidak --> d3["Ditolak dengan pesan"]
    d2 -- Ya --> d4["[Operator] Isi kondisi N/K/R dan status S/B,<br/>keterangan per baris, wajib untuk K/R,<br/>Pekerjaan Lain, foto/hasil lab"]
    d4 --> d5["[Operator] Kirim LKH: Dikirim"]
    d5 --> d6{"[Supervisor] Periksa"}
    d6 -- Tolak, alasan wajib --> d7["LKH: Ditolak"] --> d4
    d6 -- Verifikasi --> d8["LKH: Diverifikasi"] --> d9([Hari berikutnya])
```

### 4c. Tutup periode

```mermaid
flowchart TD
    e1{"Bulan periode sudah berakhir?"}
    e1 -- Belum --> e0(["Tombol Tutup Periode nonaktif"])
    e1 -- Ya --> e2["[Teknis] Cetak Laporan Pemeliharaan<br/>dari LKH terverifikasi"]
    e2 --> e3["[Klien] Tanda tangani laporan"]
    e3 --> e4["[Teknis] Unggah laporan bertanda tangan,<br/>Tutup Periode"]
    e4 --> e5{"Periode sebelumnya<br/>sudah Ditutup?"}
    e5 -- Tidak --> e6["Ditolak: 'Tutup periode sebelumnya<br/>terlebih dahulu.'"]
    e5 -- Ya --> e7["[Sistem] Periode: Ditutup<br/>progres = periode ditutup / jumlah periode"]
```

### 4d. Pengingat perpanjangan dan kendala tunggakan

```mermaid
flowchart LR
    r1["[Penjadwal 07:00] Tanggal pengingat tercapai<br/>(3 bulan sebelum akhir kontrak)"] --> r2["[Sistem] Email pengingat<br/>perpanjangan ke Marketing"]
    t1["[Finance] Catat kendala tunggakan"] --> t2["[Sistem] Project Terkendala:<br/>layanan ditangguhkan,<br/>LKH tidak bisa diisi"]
    t2 --> t3["[Finance] Selesaikan kendala"] --> t4["[Sistem] Project Berjalan"]
```

Catatan:

- LKH hanya untuk hari ini. Hari layanan yang terlewat dibiarkan tanpa LKH dan muncul di widget Kepatuhan LKH; Draft yang tanggalnya lewat terkunci, sedangkan LKH Ditolak tetap bisa diperbaiki.
- Layanan tetap berjalan walau termin belum dibayar; tunggakan ditangani lewat kendala Finance. Kendala lapangan dicatat dan diselesaikan Teknis.
- Setelah periode berjalan, tanggal dan jenis layanan kontrak tidak bisa diubah. Operator bisa ditambah, diakhiri tugasnya, atau dijadikan operator utama.
- Perpanjangan memakai quotation, Sales Order, dan project baru; aplikasi hanya mengirim email pengingat. Tidak ada status kontrak Diperpanjang. Lihat [selisih.md](selisih.md).
- Project Support Service tidak memakai BAST.

## 5. BAST (Konsultan dan Konstruksi)

```mermaid
flowchart TD
    a0["[Admin] Template BAST per tipe project<br/>berisi butir pemeriksaan"] -.-> f1
    f0([Project Konsultan/Konstruksi,<br/>tidak Dibatalkan,<br/>perusahaan Teknis]) --> f1["[Teknis] Buat BAST dari tab BAST project<br/>atau menu BAST: pilih jenis dan tahap (wajib)"]
    f1 --> k{Jenis?}
    k -- Dengan Pemeriksaan --> f2["[Teknis] Pilih template, butir disalin: Draft<br/>isi Ya/Tidak, catatan, foto<br/>(boleh cetak Form Isian untuk lapangan)"]
    f2 --> f2b["Semua butir wajib terjawab: Lengkap"]
    k -- Langsung --> f2b
    f2b --> f3["[Teknis] Unduh PDF BAST"]
    f3 --> f4["[Klien] Tanda tangan"]
    f4 --> f5["[Teknis] Unggah dokumen bertanda tangan"]
    f5 --> f6["BAST: Ditandatangani<br/>tidak dapat diubah lagi"] --> f7([Selesai])
```

BAST tidak mengubah status termin atau project.
