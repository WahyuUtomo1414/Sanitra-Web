# 08 — Planning dan Gantt dalam Satu Card

Diminta pemilik project 30 November 2026 setelah uji browser Konstruksi. Status: **Belum dikerjakan**, menunggu persetujuan task ini.

![Gambaran Planning + Gantt terpadu](mockup/08-planning-gantt-terpadu.png)

Sumber gambar: `mockup/08-planning-gantt-terpadu.html` (statis; dirender dengan Playwright di lebar 1440 px, skala 2).

## Latar belakang

Halaman Planning (`ManageProjectPlanning`) sekarang punya dua card terpisah:

- **Tahap planning**: tabel Filament untuk tambah tahap/sub, ubah, hapus, dan seret urutan;
- **Jadwal (Gantt)**: grid seret dari paket 06 §6.1.

Temuan dari pemakaian:

1. Untuk mengatur jadwal harus scroll ke card bawah, lalu kembali ke card atas untuk tambah atau ubah tahap.
2. Kolom Mulai/Selesai di Gantt memakai kalender bawaan browser (`input type=date`). Di Safari, input yang masih kosong menampilkan tanggal hari ini (mis. 30/11/2026), seolah baris itu sudah bertanggal.
3. Bar hanya bisa digeser utuh atau ditarik ujung kanannya, dan selama digeser tidak terlihat tanggal tujuannya.
4. Gantt terasa kecil: baris rapat, dan kolom kiri penuh (No, Tahap, Bobot, Mulai, Selesai).

Menurut pemilik project, Gantt lebih enak dipakai daripada tabel, jadi Gantt dijadikan tampilan utama.

## Lingkup

Hanya halaman Planning Konstruksi. **Konsultan tidak tersentuh**, karena halaman Planning hanya ada untuk Konstruksi.

Partial `resources/views/filament/resources/trans-project-hds/gantt.blade.php` juga dipakai di detail project (`TransProjectHdInfolist`, mode baca, bar Realisasi + Kurva S). Halaman itu harus tetap jalan; perubahan tampilan boleh ikut terbawa, tetapi fungsi editnya tidak.

## 8.1 Satu card, pindah tampilan lewat tombol

- Card **Tahap planning** dan **Jadwal (Gantt)** digabung menjadi satu card.
- Di kanan atas card ada tombol segmen **Gantt | Tabel**. Bawaannya Gantt.
- Pilihan terakhir diingat per browser (`localStorage`, dibungkus try/catch).
- **Tabel** tetap dipakai untuk seret urutan tahap (`reorderTable`) dan melihat kolom Detail Pekerjaan/Catatan.
- Toolbar dipakai bersama di kedua tampilan:
  - **+ Tahap**;
  - skala **Hari / Minggu / Bulan** dan **Hari ini** (khusus Gantt).
- Tombol **Susun Jadwal Otomatis** dihapus (lihat 8.6).
- Header halaman tetap seperti sekarang: Finalisasi, Buat Revisi, Excel & Salin. Section **Ringkasan** dipindah ke footer card: jumlah tahap, total bobot, paling awal, paling akhir, dan peringatan "N pekerjaan belum dijadwalkan".
- Daftar masalah sebelum finalisasi ("Belum bisa difinalisasi …") tetap tampil di atas card.

## 8.2 Gantt lebih besar dan lebih rapi

- Tinggi baris ±46 px (sekarang ±34 px). Lebar kolom hari ±34 px pada skala Hari.
- Kolom kiri hanya **No, Tahap, Bobot, ⋯**. Kolom Mulai/Selesai dihapus dari Gantt; tanggalnya terlihat di bar, tooltip, dan Tabel.
- Tahap induk tampil sebagai **bar ringkasan** tipis gelap dengan ujung bersiku, rentangnya dari anak-anaknya. Bar ini tidak bisa diseret.
- Hari Minggu diberi latar merah tipis sepanjang kolom. Hari ini diberi garis vertikal hijau dan tanggalnya ditandai di judul.
- Legenda: Rencana, Tahap induk, Belum bertanggal (pada planning Final juga Kendala terbuka).
- Baris Σ Rencana per minggu dan Σ kumulatif (paket 06 §6.1) tetap ada di bawah grid.
- Kolom kiri menempel saat timeline digulir ke kanan.

## 8.3 Klik nama tahap → sorot baris

- Klik nama tahap atau nomor di kolom kiri menyorot latar baris itu, dari kolom kiri sampai ujung kanan timeline.
- Klik lagi, atau klik baris lain, untuk memindahkan atau mematikan sorotan.
- Hanya tampilan (Alpine), tanpa request ke server.
- Saat bar diseret, barisnya otomatis ikut disorot.

## 8.4 Geser tanggal tanpa kalender

- **Seret bar** = geser mulai dan selesai bersamaan.
- **Tarik ujung kiri** = ubah tanggal mulai; **tarik ujung kanan** = ubah tanggal selesai. Sekarang hanya ujung kanan.
- Selama diseret, muncul label di atas bar: `13 Des – 17 Des · 5 hari`.
- Satuan geser hari, dibatasi periode project. Durasi minimal 1 hari.
- Disimpan **satu kali saat mouse dilepas** lewat `SaveProjectPlanningService::saveStage()` (validasi periode tetap berlaku). Bila server menolak, bar kembali ke posisi semula dan muncul notifikasi.
- Baris tanpa tanggal tampil sebagai area putus-putus **"Belum dijadwalkan · klik lalu seret untuk mengisi tanggal"** (sudah ada, `ganttDraw`), di seluruh lebar baris.
- Tanggal yang presisi diisi lewat modal **Ubah** (8.5). Form itu memakai date picker Filament (bukan kalender native), sama dengan input tanggal lain di aplikasi.
- `updateStageDates` (input ketik) tidak lagi dipakai dari Gantt. Hapus bila tidak ada pemakai lain.

## 8.5 Kelola tahap dari Gantt (menu ⋯)

- Setiap baris punya tombol **⋯** yang muncul saat baris di-hover atau disorot, dan selalu terlihat di layar sentuh.
- Isi menu:
  - **Tambah sub-pekerjaan**: hanya tahap tanpa induk;
  - **Ubah tahap** / **Ubah sub-pekerjaan**;
  - **Hapus** (merah).
- Semua item membuka **modal yang sama** dengan aksi di tabel: `stageFormComponents()`, konfirmasi hapus, dan pesan `executionDoneLabel` untuk baris yang sudah selesai/ditagih di revisi. Aturannya tetap satu, hanya tombol pemicunya yang bertambah.
- Implementasi yang disarankan: aksi Filament di halaman (`Action::make(...)->arguments(['stage' => id])`) yang dipanggil dari Gantt lewat `$wire.mountAction(...)`. Aksi tabel memanggil logika yang sama supaya tidak terduplikasi.
- **+ Tahap** di toolbar membuka modal tambah tahap yang sama.
- Planning Final: menu ⋯ dan seret tidak ada (mode baca). Role tanpa `ManagePlanning`: sama, mode baca.

## 8.6 Tanpa isi tanggal otomatis

Keputusan pemilik project, 30 November 2026.

- Tombol **Susun Jadwal Otomatis** dan `SaveProjectPlanningService::fillEmptyDates()` dihapus. Draft dari master dibuat **tanpa tanggal**, seperti sekarang.
- Alasannya: cara otomatis hanya bisa membagi periode project secara berurutan dan rata, karena sistem tidak tahu pekerjaan mana yang berjalan paralel. Tanggal yang terisi rapi membuat user mengira jadwal itu sudah dihitung dengan benar, lalu difinalisasi tanpa dicek. Tanggal kosong yang jelas lebih aman daripada tanggal tebakan.
- Baris kosong diisi dengan seret di Gantt atau lewat modal Ubah.
- Finalisasi tetap ditolak selama masih ada baris yang belum dijadwalkan (aturan yang sudah ada).
- Teks yang menyebut fitur ini ikut disesuaikan, misalnya helper text form sub-pekerjaan ("Boleh dikosongkan, lalu isi lewat Susun Jadwal Otomatis atau Gantt") dan deskripsi card.

**Catatan untuk nanti (bukan bagian paket 08): durasi standar di master tahap.** Jika pengisian cepat dibutuhkan, caranya lewat data dari perusahaan sendiri, bukan pembagian rata. Di Tipe Project, tiap tahap/sub diberi **mulai hari ke-** dan **durasi (hari)**, misalnya Mobilisasi hari ke-1 selama 7 hari, dan Galian hari ke-5 selama 10 hari. Planning baru lalu terisi sesuai standar itu, dan user tetap menyesuaikan per project. Butuh kolom baru di master, jadi dibahas terpisah.

## Di luar lingkup

- Perubahan alur finalisasi, revisi, import Excel, dan salin planning.
- Gantt di detail project tetap mode baca; hanya tampilannya yang boleh ikut berubah.
- Dependency baru (library Gantt). Tetap Alpine + CSS yang sudah ada.
- Durasi standar di master tahap (8.6, catatan untuk nanti).

## Uji

- **Browser**, di Safari dan Chrome, lebar 1366 px dan 1440 px:
  - pindah Gantt ↔ Tabel;
  - sorot baris;
  - seret dan tarik ujung kiri/kanan, lalu cek label tanggal dan penyimpanannya;
  - isi baris kosong dengan seret;
  - tambah/ubah/hapus tahap dan sub lewat ⋯;
  - Planning Final dibuka sebagai mode baca, dan detail project dicek ulang (Gantt + Kurva S).
- **E2E:** jalankan E2E Konstruksi dan Konsultan dengan preflight di CLAUDE.md.

### Data uji E2E: sedikit tapi mencakup semua kasus

Permintaan pemilik project: E2E memakai data uji yang **sedikit tapi menggambarkan semuanya**. Master Konstruksi bawaan (19 baris, 16 daun) tidak dipakai untuk spec planning, karena tanpa isi otomatis tiap baris harus diseret satu per satu.

- Tambah **tipe project Konstruksi khusus E2E** (mis. "Konstruksi Ringkas (E2E)") di seeder yang dijalankan server E2E (`tests/e2e/start-server.sh` → `SanitraMasterSeeder`). Tipe ini tidak dipakai di data lokal atau produksi; letaknya diputuskan saat dikerjakan.
- Isi masternya, cukup 4 tahap dan 6 baris daun:

  | No | Tahap | Bobot | Mewakili kasus |
  | --- | --- | --- | --- |
  | 1 | Persiapan | 20 | tahap induk: 1.1 Personel, 1.2 Peralatan (bobot dibagi rata, tanggal induk dari anak) |
  | 2 | Pekerjaan Utama | 60 | tahap tanpa sub (diisi langsung) |
  | 3 | BAST I | 10 | tahap BAST (termin dan serah terima) |
  | 4 | BAST II | 10 | tahap BAST kedua |

- Cakupan alur di spec planning:
  1. pindah Gantt ↔ Tabel;
  2. sorot baris;
  3. seret mengisi baris kosong;
  4. geser bar, tarik ujung kiri, dan tarik ujung kanan;
  5. isi tanggal lewat modal Ubah;
  6. tambah sub lewat menu ⋯ (tahap tanpa sub mendapat sub pertama);
  7. hapus lewat ⋯;
  8. finalisasi ditolak selama masih ada baris kosong, lalu berhasil setelah semua terisi;
  9. Planning Final dalam mode baca.
- Helper `fillEmptyDates` di `tests/e2e/flows/helpers/konstruksi-helpers.ts` diganti helper isi tanggal lewat modal Ubah per baris. Helper ini juga dipakai spec lain (`finalizePlanning`, dan `revisi-excel.spec.ts` baris ±106). Spec pelaksanaan, revisi, dan BAST sebaiknya pindah ke tipe E2E ini supaya cepat. Kalau tetap memakai master bawaan, isi tanggalnya lewat import Excel atau salin planning.
