# Task 05 — Halaman LKH Operator (Mobile)

**Tujuan:** operator lapangan mengisi Lembar Kerja Harian dari HP dengan nyaman. Rancangan tampilan di [README.md §4](README.md).

**Pola:** halaman Filament kustom (Livewire) di panel `dashboard`, bukan resource form. Semua simpan/kirim lewat service task 03 §4. Tailwind sesuai tema panel; tidak menambah dependency.

## 1. Halaman

- [ ] Page `App\Filament\Pages\ServiceDailyReportPage`, slug `lkh`, judul **Isi LKH**, ikon di navigasi paling atas untuk role Operator (Q2).
- [ ] Langkah 1 — pilih: kontrak tempat operator bertugas hari ini (otomatis bila hanya satu) dan tanggal (bawaan hari ini; [Q3] bisa mundur sampai 3 hari). Tanggal bukan hari layanan → pesan "Bukan hari layanan kontrak ini".
- [ ] Langkah 2 — isi (memanggil `StartDailyReportService` lalu `SaveDailyReportService`):
  - Kepala ringkas: lokasi, hari/tanggal, status LKH, alasan penolakan bila Ditolak.
  - Satu kartu per grup, urut Bagian → Grup; dapat dilipat; penanda jumlah baris belum diisi per kartu.
  - Per pekerjaan: nama, tombol segmented **N / K / R** dan **S / B** (target sentuh ≥ 44px), kolom Keterangan muncul bila K atau R atau bila pekerjaan punya catatan petunjuk (pH, debit, hasil lab).
  - Tombol cepat per kartu dan untuk seluruh lembar: **"Semua Normal & Sudah"** (hanya mengisi baris yang masih kosong).
  - Bagian D: tombol **Tambah Pekerjaan Lain** (nama, kondisi, status, keterangan).
  - Catatan umum dan unggah foto (`FileUpload` dengan `accept="image/*"` dan atribut `capture` agar langsung membuka kamera), disimpan ke `ms_document`.
- [ ] Simpan otomatis (debounce, `wire:model.live.debounce`) sebagai Draft, dengan indikator "Tersimpan".
- [ ] Bar bawah menempel: "x baris belum diisi" dan tombol **Kirim** (aktif bila lengkap) → `SubmitDailyReportService`.
- [ ] Setelah Dikirim/Diverifikasi: tampilan baca saja.
- [ ] Project Terkendala: halaman menampilkan "Layanan sedang ditangguhkan" tanpa form.

## 2. Riwayat operator

- [ ] Daftar LKH milik operator 30 hari terakhir: tanggal, status, alasan tolak; ketuk untuk membuka.
- [ ] Penanda hari layanan yang belum punya LKH di periode berjalan (dipakai juga dashboard Teknis, task 07).

## 3. Mobile

- [ ] Uji di viewport 375×812: tanpa scroll horizontal, sidebar tertutup, tombol tidak bertumpuk.
- [ ] Menu operator ringkas: hanya Isi LKH dan Riwayat (navigasi lain disembunyikan oleh permission).
