# Contekan demo: Konstruksi dan Support Service

Untuk presentasi progres di staging (https://sanitra-staging.jasanya.id). Data demo dibuat dengan `DemoKonstruksiSeeder` dan `DemoSupportServiceSeeder` (lihat [seeding.md](seeding.md)): keduanya mulai 1 September 2026 dan sudah berjalan sampai kemarin. Nama project berakhiran "(Demo)".

Login memakai akun contoh (password akun contoh, sama untuk semua):

| Akun | Peran di demo |
| --- | --- |
| `marketing@gmail.com` | Quotation dan Sales Order |
| `ppic@gmail.com` | Project, planning, BAST |
| `teknis.konstruksi@gmail.com` | Centang tahap Konstruksi |
| `teknis.ss@gmail.com` | Kontrak layanan, tutup periode |
| `operator@gmail.com` | Isi LKH (paling bagus dari HP) |
| `supervisor@gmail.com` | Verifikasi atau tolak LKH |
| `finance@gmail.com` | Invoice dan pembayaran |

Siapkan beberapa tab browser (atau jendela incognito) yang sudah login dengan akun berbeda, supaya tidak bolak-balik logout.

## 1. Konstruksi: IPAL Biofilter PT Bintang Toedjoe

Ceritanya: project 5 bulan (1 Sep 2026 – 31 Jan 2027), sekarang di tahap instalasi MEP, sedikit terlambat dari planning karena galian sempat tergenang.

1. **Quotation → SO** (marketing). Menu Quotation, buka quotation PT Bintang Toedjoe (Disetujui). Tunjukkan item, PPN, dan skema termin DP 20 / 40 / 35 / Retensi 5. Klik ke Sales Order-nya: tab Skema Termin menunjukkan Uang Muka Lunas dan Progres 1 Sudah Ditagih.
2. **Project** (ppic). Menu Project, buka PRO/26/08/0002. Progres 53,33%.
3. **Planning**. Tombol Planning: status Final, tampilan Gantt. Tunjukkan Excel & Salin, lalu Unduh Excel (lembar Planning dan Cara Isi).
4. **Kurva S**. Tombol Kurva S: rencana sekitar 62%, realisasi 53%, deviasi merah "Terlambat". Tabel per minggu menandai minggu yang terkendala. Tombol Unduh PDF.
5. **Kendala**. Tab Kendala di project: "Muka air tanah naik…", sudah selesai dengan solusi pompa dewatering. Ini yang membuat galian molor 10 hari.
6. **Demo langsung: centang tahap** (teknis.konstruksi). Tab Tahap, klik kotak centang baris "Instalasi perpipaan", lalu Tandai selesai. Progres naik, Kurva S ikut naik.
7. **Invoice dan pembayaran** (finance). Menu Invoice: invoice Progres 1 Belum Dibayar. Catat Pembayaran dengan foto bukti transfer, lalu Konfirmasi Pembayaran. Termin jadi Lunas.
8. **Yang berikutnya** (cukup diceritakan): Finishing, Test & Commissioning, BAST I (serah terima, unggah dokumen bertanda tangan), masa pemeliharaan, BAST II, lalu retensi ditagih.

## 2. Support Service: Pemeliharaan IPAL Pejaten Village

Ceritanya: kontrak pemeliharaan 12 bulan (1 Sep 2026 – 31 Agu 2027), Rp 240 juta + PPN, ditagih per bulan. Operator jaga setiap hari.

1. **Quotation → SO** (marketing). Quotation PT Panca Permata Pejaten memakai template termin "Support Service 12 bulan" (Bulan ke-1 sampai ke-12). Di SO: Bulan ke-1 sampai ke-3 Lunas, Bulan ke-4 Sudah Ditagih, sisanya Menunggu.
2. **Kontrak layanan** (teknis.ss). Menu Kontrak Layanan, buka SVC/26/08/0001. Tunjukkan lokasi, Full Service setiap hari, supervisor, Pengingat Perpanjangan 31 Mei 2027 (tiga bulan sebelum habis).
3. **Periode Layanan** (tab di kontrak). September sampai November Ditutup dan Lunas, masing-masing ada Laporan Bertanda Tangan. Desember Berjalan. Klik Cetak Laporan pada Desember untuk menunjukkan laporan bulanan dari LKH.
4. **Lembar Kerja Harian** (menu). Daftar LKH sejak 1 September. Yang menarik ditunjukkan:
   - 21 September dan 5 November: **Tidak Diisi** (dibuka tapi tidak dikirim sampai hari berganti).
   - 14 September, 9 dan 23 Oktober, 17 November: tidak ada LKH sama sekali.
   - 16 Oktober: sempat **ditolak** supervisor, lalu diperbaiki operator keesokan harinya.
   - Tanggal 9, 18, dan 27: ada pekerjaan berkondisi Kurang dengan keterangan.
5. **Demo langsung: verifikasi** (supervisor). LKH 10 Desember masih Dikirim. Buka, klik Verifikasi (atau Tolak dengan alasan).
6. **Demo langsung: isi LKH dari HP** (operator). Dashboard menampilkan kartu lokasi Pejaten Village, Isi LKH, "Semua Normal & Sudah", tambah foto, Kirim. LKH hanya bisa diisi untuk hari ini, jadi lakukan pada hari presentasi.
7. **Tagihan** (finance). Invoice Desember Belum Dibayar, jatuh tempo 16 Desember. Bisa dibayar langsung seperti di Konstruksi.
8. **Yang otomatis** (cukup diceritakan): tiap tanggal 1 sistem membuka periode bulan itu dan termin bulannya jadi Siap Ditagih, Finance dapat email. Tiap awal bulan Teknis menutup periode bulan lalu dengan laporan bertanda tangan. Tiga bulan sebelum kontrak habis, Marketing dapat email pengingat perpanjangan. Perpanjangan dibuat sebagai SO dan project baru.

## 3. Catatan

- Ini progres, bukan sistem final. Perubahan saat UAT wajar.
- Pertanyaan untuk klien: perlu konfirmasi customer di BAST sederhana? Tetap ditagih saat layanan ditangguhkan karena tunggakan?
- Halaman Isi LKH dan Gantt tampilannya masih berbeda dari halaman lain (belum memakai komponen Filament).
- Di daftar juga ada SO/26/12/0003 dan 0004 bernama "UJI STAGING", sisa uji staging 11 Desember. Abaikan atau pakai pencarian.
- Langkah demo langsung mengubah data. Kalau ingin mengulang dari awal, data demo harus dihapus dulu lalu seeder dijalankan lagi.
