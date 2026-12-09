# Analisa kode, database, dan lifecycle data — 6 Desember 2026

Diminta pemilik project setelah rombak data master. Tujuannya menjawab tiga pertanyaan: apa yang perlu dioptimasi, bagaimana kondisi database, dan apakah lifecycle data (status dan file) sudah lengkap.

## Kesimpulan singkat

Aplikasi **sehat untuk volume sekarang** (puluhan sampai ratusan transaksi per bulan). Tidak ada temuan yang mendesak atau berbahaya. Semua halaman yang diukur selesai di bawah 300 ms dengan waktu database di bawah 10 ms.

Yang perlu dikerjakan sebelum produksi atau saat data mulai banyak:

1. **Log aktivitas tidak pernah dibersihkan.** Tabel `activity_log` terus bertambah (perlu satu baris jadwal).
2. **Halaman View Project menjalankan 72 query**, sebagian besar pengecekan yang sama diulang (planning final, status).
3. **Beberapa daftar dan widget menghitung per baris atau per bulan** (N+1 kecil). Aman di 10–25 baris per halaman, tetapi bisa dirapikan.
4. **Ada dua lubang lifecycle:** status kontrak `Diperpanjang` belum pernah dipakai, dan LKH Draft dari hari yang sudah lewat menggantung selamanya.

Detail dan prioritas ada di bawah.

## Cara analisa

- **Kode:** 41 model, 77 service, 220 file Filament, 61 migration, 24 policy, 4 command terjadwal.
- **Pengukuran nyata:** setiap halaman dibuka lewat HTTP kernel di SQLite sementara. Datanya master baru + contoh Konstruksi + contoh transaksi + data E2E Support Service. Jumlah query dan waktunya dihitung. MySQL lokal dan staging tidak disentuh.
- **Audit dependensi:** `composer audit` dan `npm audit`.

## 1. Performa

### Hasil ukur per halaman

Data contoh kecil: 7 quotation, 4 project, 48 tahap, 6 invoice, 2 kontrak. Angka penting adalah **query yang berulang per baris**, karena itu yang membengkak saat data bertambah.

| Halaman | Query | Waktu | Catatan |
| --- | ---: | ---: | --- |
| Dashboard (Super Admin / Finance / Marketing) | 23–25 | 170–250 ms | Widget menghitung per bulan (lihat 1.3) |
| Daftar Quotation, Invoice, Payment, BAST, Kontrak | 5–7 | 50–125 ms | Baik |
| Daftar Sales Order | 16 | 70 ms | Termin dimuat per baris (×5) |
| Daftar Project | 9–12 | 70 ms | Baik; progres Konstruksi dihitung per baris (1.2) |
| Daftar LKH | 13 | 55 ms | Jumlah Kurang/Rusak dihitung per baris |
| Daftar Klien / Item / Karyawan / Tipe Project | 14–27 | 80–110 ms | Cek "boleh dihapus?" per baris (×6–10) |
| **View Project Konstruksi** | **72** | 290 ms | Cek planning final ×19, status ×12 (1.1) |
| View SO / Quotation / Kontrak / Invoice | 8–17 | 50–70 ms | Baik |
| Tampilan LKH (halaman baru) | 2 | 33 ms | Baik |

Pengaturan Filament sudah hemat: polling widget mati, global search mati, dan relation manager dimuat terpisah.

### 1.1 View Project: pengecekan berulang — prioritas **sedang**

`hasFinalPlanning()` / `finalPlanning()` (query `ofMany` dengan join) dipanggil di banyak `visible()` tombol header dan infolist. Lookup `ms_status` juga diulang 12×. Hasilnya 72 query untuk satu halaman.

**Saran:** muat `finalPlanning` dan `status` sekali (`$record->loadMissing([...])` di `mount`/`resolveRecord`), lalu pakai relasi yang sudah dimuat, bukan `->exists()` baru. Untuk `ProjectMutation::statusId()`, simpan hasilnya per request dengan helper `once()` (bawaan Laravel). Perkiraan turun ke ±20 query.

### 1.2 Progres Konstruksi dihitung ulang di setiap tampilan — prioritas **rendah–sedang**

- **Masalahnya:** `TransProjectHd::displayProgress()` mengambil semua tahap dan menghitung bobot. Ini terjadi untuk setiap baris project Konstruksi di daftar Project, widget Project Berjalan, dan infolist.
- **Penyebabnya:** kolom `progress_percentage` bertipe `unsignedTinyInteger` (bilangan bulat), padahal tampilan butuh desimal.
- **Efek sampingnya:** urutan sortir di daftar memakai angka bulat, sementara angka yang tampil desimal.

**Saran:** ubah kolom menjadi `decimal(5,2)`, lalu simpan progres desimal di `RecalculateProjectProgressService` yang memang sudah dipanggil setiap tahap berubah. Setelah itu `displayProgress()` cukup membaca kolom. Ini perlu migration dan pengujian ulang Kurva S dan termin.

### 1.3 Widget dashboard menghitung per bulan — prioritas **rendah**

- Grafik Finance: 7 query `sum(amount)`.
- Grafik Marketing: 12 query `count(*)`.

Masing-masing bisa jadi **satu query** dengan `groupBy` bulan. Semua 19 widget juga dimuat langsung (`$isLazy = false`). Itu sengaja supaya dashboard langsung terisi, tetapi semua query jalan sekaligus saat halaman dibuka.

### 1.4 Daftar master: cek "boleh dihapus" per baris — prioritas **rendah**

Tombol Hapus di daftar Klien, Item, Karyawan, dan Tipe Project memanggil `exists()` per baris untuk memeriksa apakah record sudah dipakai transaksi. Jumlahnya dibatasi ukuran halaman (10–25), jadi aman. Kalau ingin rapi, pakai `withExists()` di query tabel.

Hal serupa:

| Lokasi | Yang dihitung per baris | Saran |
| --- | --- | --- |
| Daftar LKH | Jumlah Kurang/Rusak | `withCount` |
| Periode Layanan | `paymentLabel()` dan `dailyProgress()` | Eager load `term.invoiceDetails.invoice.status` dan `withCount` LKH Terverifikasi |
| Daftar SO | Termin | Eager load |

### 1.5 Email dikirim langsung saat aksi — prioritas **rendah (sekarang)**

Email project baru, termin Siap Ditagih, dan pengingat dikirim **sinkron** saat tombol ditekan. Error SMTP sudah ditangkap (`try/catch` + `report()`), jadi aksi tidak gagal. Tetapi kalau SMTP lambat, tombol terasa lama.

Saat penerima atau volume bertambah, ubah notifikasi menjadi `implements ShouldQueue` dan jalankan `queue:work` lewat cron (`--stop-when-empty` di shared hosting). Belum perlu sekarang.

## 2. Database

### Yang sudah baik

- **Uang** memakai `decimal(20,6)`, bukan float.
- **Relasi:** semua tabel transaksi memakai foreign key (`constrained`). Tabel transaksi utama punya index `(status_id, transaction_date)`; anak tabel punya index atau unique `(induk, sequence)`.
- **Nomor dokumen** dibuat dalam transaksi dengan penguncian baris di `sys_code_sequence`. Aman dari nomor kembar saat dua orang menyimpan bersamaan. Ada 68 `lockForUpdate` dan 69 `DB::transaction` di service.
- **Soft delete + audit** (`created_by`, `updated_by`, `deleted_by`) seragam lewat trait migration.
- **Batasan unik penting ada:** satu SO per quotation, satu project per SO, satu kontrak per project, satu LKH per kontrak per tanggal.

### Catatan

| # | Temuan | Dampak | Saran |
| --- | --- | --- | --- |
| D1 | `activity_log` tidak pernah dibersihkan. Config `clean_after_days = 365`, tetapi `activitylog:clean` tidak dijadwalkan. 16 model mencatat setiap perubahan | Tabel tumbuh terus dan halaman Log Aktivitas makin berat | Tambah `Schedule::command('activitylog:clean')->weekly();` di `routes/console.php` |
| D2 | `ms_company.parent_id` dan `pic_employee_id` tanpa foreign key (kolom biasa) | Bisa menunjuk ID yang sudah tidak ada | Tambah FK lewat migration, atau biarkan (perusahaan jarang berubah) |
| D3 | `trans_bast.ref_id` polimorfik tanpa FK (memang tidak bisa) | Aman selama BAST hanya dibuat lewat service | Tidak perlu tindakan |
| D4 | Unique `(contract_id, report_date)` di LKH berlaku juga untuk baris yang di-soft-delete | LKH yang dihapus memblokir LKH baru di tanggal yang sama | Saat ini LKH tidak bisa dihapus, jadi aman. Perhatikan bila nanti ada fitur hapus |
| D5 | `deleted_at` tidak diindex (bawaan Laravel) | Tidak terasa di volume sekarang | Tidak perlu tindakan |
| D6 | `progress_percentage` bilangan bulat | Lihat 1.2 | Ubah ke `decimal(5,2)` |
| D7 | Log Laravel memakai channel `single` (satu file `laravel.log`) | File log terus membesar di server | Di `.env` server: `LOG_STACK=daily` dan `LOG_DAILY_DAYS=14` (tanpa ubah kode) |
| D8 | Session dan cache memakai tabel database | Normal untuk shared hosting; session lama dibersihkan otomatis oleh Laravel | Tidak perlu tindakan |

## 3. Lifecycle data

### Status dokumen

Alur utama sudah tertutup dari awal sampai akhir:

```
Quotation Draft → Dikirim → Disetujui / Ditolak
  └─ Disetujui → SO Berjalan → Project Berjalan ⇄ Terkendala → Selesai (SO ditutup "Selesai")
                     │                            └─ Dibatalkan (lewat Tutup SO manual)
                     └─ Termin Draft → Menunggu → Siap Ditagih → Ditagih → Lunas
                                                         Invoice Belum Bayar → Lunas / Batal
                                                         Pembayaran Menunggu → Dikonfirmasi / Ditolak
Support Service: Kontrak Aktif → Berakhir (periode terakhir ditutup / SO ditutup)
  Periode Terjadwal → Berjalan (jadwal harian 00:10) → Ditutup (unggah laporan bertanda tangan)
  LKH Draft → Dikirim → Terverifikasi / Ditolak → (perbaiki) → Dikirim
```

Temuan:

| # | Temuan | Dampak | Saran |
| --- | --- | --- | --- |
| L1 | Status kontrak **`Extended` (Diperpanjang) tidak pernah diset** oleh kode mana pun. Pengingat perpanjangan sudah terkirim, tetapi alur perpanjangannya belum ada. Satu project hanya boleh punya satu kontrak, jadi perpanjangan harus lewat quotation, SO, dan project baru | Status ini membingungkan di filter; tidak ada jejak "kontrak lanjutan dari kontrak X" | Putuskan alurnya: (a) hapus status `Extended`, perpanjangan = kontrak baru, atau (b) buat aksi "Perpanjang" yang menautkan kontrak lama ke yang baru. Perlu keputusan bisnis |
| L2 | **LKH Draft dari hari yang sudah lewat menggantung selamanya.** Sejak aturan "hanya hari ini", Draft kemarin tidak bisa diisi atau dikirim lagi, tetapi tetap berstatus Draft dan dihitung di widget Kepatuhan ("Draft") | Angka Draft di dashboard naik terus | Tampilkan Draft lewat hari sebagai "Tidak dikirim" (cukup di tampilan), atau tandai otomatis lewat jadwal harian |
| L3 | Quotation **tidak punya masa berlaku** (tidak ada `valid_until`). Quotation Dikirim bisa menunggu selamanya | Daftar Quotation Dikirim menumpuk | Opsional: kolom berlaku sampai + filter "kedaluwarsa". Perlu keputusan bisnis |
| L4 | Invoice jatuh tempo **tidak punya status** "Terlambat"; dihitung dari `due_date` saat tampil dan diingatkan lewat email harian | Sudah benar; tidak perlu status tambahan | — |
| L5 | Pengguna **tanpa data karyawan** tetap boleh masuk panel (`canAccessPanel` mengembalikan true bila `employee_id` kosong). Karyawan nonaktif sudah ditolak | Akun yatim tetap bisa login, walau izinnya tetap dibatasi role | Tolak login bila `employee_id` kosong, kecuali Super Admin |

### File unggahan

- Lampiran (bukti bayar, BAST bertanda tangan, laporan periode, dokumen klien/karyawan) disimpan di disk `local` (privat) dan dibuka lewat URL sementara. Ini sudah benar.
- **File tidak pernah dihapus** saat record di-soft-delete. Ini wajar untuk dokumen bukti (audit), tetapi folder `storage/app` akan terus tumbuh. Belum perlu tindakan; pantau ukuran folder di hosting.
- File sementara import planning (`tmp/planning-import`) sudah dihapus setelah dipakai. File unggahan Livewire dibersihkan otomatis oleh Livewire.

### Jadwal (cron)

Semua jadwal butuh cron `schedule:run` aktif di server (lihat `docs/deployment.md` §4):

- `service:activate-periods`: setiap hari pukul 00:10.
- Pengingat perpanjangan kontrak dan pengingat invoice jatuh tempo: setiap hari pukul 07:00.
- `error-log:prune`: setiap minggu.

Tambahkan juga `activitylog:clean` (D1).

## 4. Keamanan dependensi

- **`composer audit`:** tidak ada celah.
- **`npm audit`:** 1 celah *high* di paket `ws` (WebSocket). Paket ini hanya dipakai alat build/dev (Vite/Playwright), tidak ikut ke server dan tidak dimuat di browser pengguna. Risikonya rendah. Bisa diperbarui dengan `npm audit fix`; ini perubahan dependensi, jadi perlu persetujuan dulu.

## 5. Kualitas kode

- **Struktur konsisten:** logika bisnis di service (`app/Services/*`), Filament hanya UI, dan izin lewat Shield dan policy.
- **Uji otomatis:** hanya E2E Playwright, sesuai aturan project. Cakupannya luas: 386 skenario lintas role dan Safari.
- Belum ada pengaman N+1 otomatis (`Model::preventLazyLoading()`). Saran: aktifkan **hanya di lokal** (`! app()->isProduction()`) supaya lazy loading baru langsung ketahuan saat development.

## Rekomendasi urutan kerja

| Urutan | Pekerjaan | Usaha | Butuh keputusan? |
| ---: | --- | --- | --- |
| 1 | Jadwalkan `activitylog:clean` (D1); set `LOG_STACK=daily` di server (D7) | 10 menit | Tidak |
| 2 | Rapikan query View Project (1.1) | ½ hari | Tidak |
| 3 | Tampilan LKH Draft yang lewat hari (L2) | ½ hari | Pilih: hanya tampilan atau tandai otomatis |
| 4 | Alur perpanjangan kontrak (L1) | 1–2 hari | Ya |
| 5 | Progres desimal tersimpan (1.2, D6) | 1 hari + uji ulang | Tidak |
| 6 | Widget per bulan jadi satu query; `withExists`/`withCount` di daftar (1.3, 1.4) | ½ hari | Tidak |
| 7 | `preventLazyLoading` di lokal; login tanpa karyawan (L5) | 1 jam | Tidak |
| 8 | Email lewat antrean (1.5), masa berlaku quotation (L3) | Nanti | Ya |
