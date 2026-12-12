# Migrasi Data Lama (import project berjalan dari Excel)

Dirancang 12 Desember 2026 bersama pemilik project, sebagai bahan penawaran tambahan kedua. **Belum dikerjakan.** Pasangannya: [portal-client/](../portal-client/README.md).

## 1. Latar belakang

Sebelum go live, banyak project lama yang masih berjalan harus masuk ke aplikasi supaya termin, invoice, progres, dan portal klien langsung bisa dipakai. Datanya banyak, jadi diperlukan jalur import dengan tabel penampung, validasi, pratinjau, lalu posting ke tabel utama di belakang layar.

Fitur ini dipakai **sekali menjelang go live**, tetapi tetap dibuat sebagai fitur di aplikasi, bukan skrip SQL. Alasannya:

- validasi bisa diulang sampai bersih;
- error terlihat per sheet dan baris;
- setiap project masuk secara utuh atau tidak sama sekali.

Acuan pola: Sales Import Keysoft (keyone-online, `requirmend_dev/sales import`). Pola yang dipakai dari sana: staging + validasi + pratinjau + batch yang digerakkan halaman tanpa worker antrean.

## 2. Keputusan

| No | Keputusan | Alasan |
| --- | --- | --- |
| M1 | **Satu file Excel = satu project lengkap**, dari quotation sampai BAST atau kondisi terakhirnya. Isinya dibagi per sheet. | Kalau ada yang salah, cukup satu project yang ditolak, dan errornya jelas ada di sheet dan baris mana. |
| M2 | Hanya **Konsultan** dan **Konstruksi**. Support Service tidak masuk. | Sama dengan cakupan portal klien. |
| M3 | Posting **hanya insert**. Total, PPN, grand total, nominal termin, dan status diambil apa adanya dari Excel. Tidak ada perhitungan ulang. | Keputusan 12 Desember: lebih sederhana dan cepat. Kurva S, Gantt, dan grid jadwal tetap dihitung saat halaman dibuka, jadi otomatis ikut data yang diimpor. |
| M4 | Pengecualian M3: setelah insert, `progress_percentage` dan `progress_exact` project diisi sekali oleh `RecalculateProjectProgressService`, dari tahap yang berstatus Completed. | Dua kolom ini disimpan di database, bukan dihitung saat dibuka. Kalau diisi dari Excel, angkanya bisa tidak cocok dengan tahap yang dicentang. Service ini tidak mengirim notifikasi dan tidak mengubah termin. |
| M5 | Karena tidak ada perhitungan, **validasi wajib ketat** dan memeriksa konsistensi angka (lihat §6). | Angka yang salah di Excel akan tampil apa adanya. |
| M6 | **Nomor dokumen lama ditulis apa adanya** (QUO, SO, PRO, INV, PAY, BAST). Nomor lama tidak masuk ke penghitung `sys_code_sequence`. Dokumen baru setelah go live tetap memakai `GenerateCodeService`. | Keputusan 12 Desember. Nomor lama sudah dipakai di surat dan invoice yang dikirim ke klien. |
| M7 | Proses di belakang layar **tanpa worker antrean**: halaman import memanggil langkah berikutnya otomatis (`wire:poll`) sampai semua file selesai. Satu langkah = satu file. | Server staging di Hostinger tidak menjalankan worker. Pola ini sudah dipakai di Sales Import Keysoft. Seeder demo membuktikan satu project lengkap masuk dalam hitungan detik, jauh di bawah batas waktu request. |
| M8 | Satu file diposting dalam **satu transaksi database**. Gagal di tengah = seluruh project batal, status file menjadi Gagal dengan pesannya. | Tidak ada project setengah jadi. |
| M9 | Selama posting tidak ada email, notifikasi, atau pengecekan termin siap tagih. Status termin, invoice, pembayaran, dan BAST diambil dari Excel. | Ini data sejarah, bukan kejadian baru. |
| M10 | Lampiran (bukti transfer, BAST bertanda tangan, foto kendala) **tidak** ikut Excel. Diunggah manual lewat halaman biasa setelah import. | Excel hanya untuk data. |
| M11 | Master **Klien (beserta kontak), Item, dan Satuan** ikut di file project, di sheet paling depan. Kode yang belum ada dibuat baru; kode yang sudah ada dipakai apa adanya. Karyawan, rekening, perusahaan, dan tipe project **hanya dirujuk** dan harus sudah ada. | Keputusan 12 Desember: klien cukup mengisi satu file per project. Karyawan terhubung ke akun login dan role, sedangkan rekening, perusahaan, dan tipe project jumlahnya sedikit, jadi diisi manual sekali. |
| M12 | UAT fitur ini **digabung dalam satu file UAT** bersama Portal Client dan modul yang sudah ada, tidak dibuat file terpisah. | Keputusan 12 Desember. |

## 3. Tabel penampung

Awalan `sys_`, seperti `sys_import_log`.

### 3.1 `sys_legacy_import_hd` (satu baris per file)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | |
| `batch_uuid` | uuid, index | Mengelompokkan file yang diunggah bersamaan |
| `file_name` | string | Nama asli file |
| `file_path` | string | Disimpan di disk `local`, nama aman `legacy-import-{id}-{Ymd-Hi}.xlsx` |
| `project_category` | string(32), nullable | Konsultan / Konstruksi, dibaca dari sheet Project |
| `project_code` | string(50), nullable | Nomor PRO dari file, untuk pencarian |
| `status` | string(32) | Lihat §5 |
| `total_rows`, `error_rows` | int | |
| `message` | text, nullable | Pesan level file, misalnya sheet wajib tidak ada atau error saat posting |
| `posted_project_id` | FK `trans_project_hd`, nullable | Diisi setelah posting berhasil |
| `posted_records` | json, nullable | Daftar ID per tabel yang dibuat, untuk Batalkan Impor |
| `locked_at` | datetime, nullable | Penjaga agar satu file tidak diproses dua tab sekaligus |
| `created_by`, `updated_by`, timestamps | | |

### 3.2 `sys_legacy_import_dt` (satu baris per baris Excel)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | |
| `import_hd_id` | FK, cascade delete | |
| `sheet` | string(32) | Nama sheet |
| `row_number` | int | Nomor baris di Excel, untuk pesan error |
| `payload` | json | Isi baris setelah dirapikan (trim, tanggal, angka) |
| `errors` | json, nullable | Daftar pesan error baris ini |

Tidak ada tabel penampung per sheet; isi sheet disimpan di `payload`.

## 4. Template Excel

Template dibuat oleh PHP (tombol **Unduh Template** per kategori), supaya nama sheet dan kolom selalu sama dengan validasi. Setiap template punya sheet **Petunjuk**, dan dropdown untuk kolom berpilihan (status, metode bayar, jenis PPN).

Data master dirujuk dengan **kode master**. Klien, Item, dan Satuan boleh dibuat dari sheet master di file yang sama (M11). Karyawan, perusahaan, tipe project, dan rekening harus sudah ada di aplikasi.

| Sheet | Baris | Kolom utama |
| --- | --- | --- |
| Master Klien | 0 atau lebih | Kode klien, nama, alamat, telepon, email, kode karyawan PIC (opsional), keterangan. Kontak (nama, jabatan, telepon, email, kontak utama Y/T) di sheet **Master Kontak** dengan kode klien sebagai rujukan |
| Master Item | 0 atau lebih | Kode item, nama, kode kategori item (harus sudah ada), kategori project, keterangan |
| Master Satuan | 0 atau lebih | Kode satuan, nama, jenis satuan, keterangan |
| Project | 1 | Kategori, kode PRO, tanggal, kode tipe project, kode klien, kode perusahaan, kode karyawan PIC, nama project, tanggal mulai dan selesai, status project, catatan |
| Quotation | 1 | Kode QUO, tanggal, cara bayar, jenis PPN, subtotal, total diskon, PPN, grand total, status (Approved), catatan |
| Item | banyak | No urut, kode item, kode satuan, qty, harga satuan, diskon, total, catatan. Dipakai untuk item quotation sekaligus salinan item SO. |
| Sales Order | 1 | Kode SO, tanggal, status (Open/Closed), alasan tutup, catatan tutup |
| Termin | banyak | No urut, nama termin, persen, nominal, ambang progres, retensi (Y/T), status (Pending / Ready to Bill / Invoiced / Paid), catatan |
| Tahap (Konsultan) | banyak | No urut, nama tahap, detail pekerjaan (poin dipisah `;`), bobot, status, tanggal mulai dan selesai, catatan |
| Planning (Konstruksi) | banyak | No baris berjenjang (`1`, `1.1`, `1.2`, `2`), nama pekerjaan, detail, bobot, rencana mulai dan selesai, tanggal dicentang (kosong = belum), catatan. Satu sheet ini membentuk planning versi 1 Final sekaligus tahap pelaksanaan (`trans_project_dt` dengan `planning_dt_id`). |
| Invoice | banyak | Kode INV, tanggal, jatuh tempo, kode rekening, no urut termin yang ditagih (dipisah koma), subtotal, PPN, grand total, status (Unpaid / Paid / Void), catatan |
| Pembayaran | banyak | Kode PAY, kode INV, tanggal, nominal, metode, no referensi, status (Confirmed / Rejected), catatan |
| BAST | 0–2 | Kode BAST, tanggal, jenis (Konsultan; Konstruksi I/II), nama pekerjaan, tempat, kode karyawan penyerah, nama dan jabatan penerima, status (Draft / Signed), catatan |

## 5. Alur dan status

```text
Unggah (banyak file sekaligus)
  → Dibaca      : isi semua sheet ditulis ke sys_legacy_import_dt
  → Divalidasi  : status Valid atau Tidak Valid
  → Pratinjau   : ringkasan per file, error per sheet dan baris
  → Posting     : satu file per langkah, dalam satu transaksi DB
  → Terposting / Gagal
```

| Status file | Arti | Aksi tersedia |
| --- | --- | --- |
| `uploaded` | Baru diunggah | Hapus |
| `invalid` | Ada error | Lihat error, Unggah Ulang (ganti file), Hapus |
| `valid` | Siap diposting | Posting, Hapus |
| `posting` | Sedang diproses | — |
| `posted` | Masuk ke tabel utama | Buka Project, Batalkan Impor |
| `failed` | Error saat posting, semua perubahan dibatalkan | Lihat pesan, Validasi Ulang, Hapus |

**Halaman** `Pages/LegacyImport` hanya untuk Super Admin dan Admin. Halaman ini punya tabel file, tombol Unduh Template, Unggah, Validasi Semua, dan Posting Semua Valid, plus bilah progres.

Selama ada file berstatus `uploaded`, `valid` yang sudah diminta diposting, atau `posting`, halaman menjalankan `wire:poll` yang memanggil `runNext()`. Setiap panggilan:
1. mengambil satu file dengan update atomik (`where status = X and locked_at is null`);
2. mengerjakan satu langkah;
3. membuka kunci.

File yang terkunci lebih dari 10 menit dianggap macet. Karena posting dalam satu transaksi, file macet aman dikembalikan ke status sebelumnya.

**Batalkan Impor** menghapus semua baris di `posted_records`. Ini hanya boleh dilakukan bila project belum punya transaksi baru setelah import, misalnya invoice, pembayaran, atau tahap yang dicentang. Fitur ini dimatikan setelah go live lewat setting `SANITRA_LEGACY_IMPORT_ENABLED`.

## 6. Validasi

**Per file:**
- semua sheet wajib ada;
- kategori di sheet Project sesuai template;
- satu file hanya satu project.

**Master:**
- kode karyawan, perusahaan, tipe project, dan rekening ada dan aktif;
- tipe project sesuai kategori;
- kode klien, item, dan satuan yang dirujuk ada di aplikasi **atau** di sheet master file itu;
- baris sheet master dengan kode yang **sudah ada** di aplikasi tidak mengubah data lama; bila nama berbeda, tampil sebagai peringatan (bukan error);
- kode master baru yang sama di beberapa file dalam satu batch harus isinya identik; bila berbeda, semua file itu ditolak dengan pesan yang menunjuk file lainnya;
- nama klien baru yang mirip nama klien yang sudah ada (kode berbeda) tampil sebagai peringatan, supaya tidak terbentuk klien ganda.

**Nomor dokumen (M6):**
- format sama dengan nomor sistem (`QUO/yy/mm/nnnn`, dll.);
- belum dipakai di database, termasuk baris yang dihapus lunak;
- tidak dobel di file lain dalam batch yang sama;
- tidak berada di **bulan berjalan atau sesudahnya** (lihat Q1).

**Konsistensi angka (M5):**
- total item = qty × harga − diskon (toleransi Rp 1);
- subtotal = Σ total item;
- grand total = subtotal − diskon + PPN;
- Σ persen termin = 100;
- nominal termin = persen × grand total SO (toleransi Rp 1);
- Σ bobot tahap = 100: Konsultan per project, Konstruksi per tingkat seperti aturan planning sekarang;
- grand total invoice = Σ nominal termin yang ditagih + PPN;
- satu termin hanya di satu invoice yang tidak Void.

**Konsistensi status:**
- termin Paid hanya bila invoicenya Paid;
- termin Invoiced hanya bila invoicenya Unpaid;
- invoice Paid wajib punya pembayaran Confirmed sebesar grand total (lihat Q2);
- project Completed wajib semua tahap Completed dan, untuk Konstruksi, BAST II Signed;
- tanggal dicentang Konstruksi tidak boleh di masa depan;
- urutan tanggal masuk akal: QUO ≤ SO ≤ PRO ≤ invoice ≤ pembayaran.

## 7. Yang dibuat saat posting

Urutannya di dalam satu transaksi:
0. Master baru (Klien, Kontak, Item, Satuan) yang kodenya belum ada. Kode master baru memakai kode dari Excel, bukan `GenerateCodeService`. Bila posting file gagal, master baru dari file itu ikut batal. Bila file lain di batch sudah membuat kode yang sama lebih dulu, master itu dipakai, tidak dibuat ulang.
1. Quotation dan itemnya.
2. Termin.
3. SO, salinan item, dan `order_hd_id` di termin.
4. Project.
5. Planning v1 Final dan tahap (Konstruksi), atau tahap saja (Konsultan).
6. Invoice dan detailnya.
7. Pembayaran.
8. BAST.
9. `RecalculateProjectProgressService` (M4).
10. Satu baris `trans_project_monitoring` bercatatan "Diimpor dari data lama (file …)".

Kolom audit:
- `created_by` diisi user yang memposting.
- `created_at` diisi waktu posting.
- Tanggal transaksi diambil dari Excel.

Log aktivitas per baris dimatikan selama posting. Sebagai gantinya dicatat satu entri per project.

## 8. Test E2E (Playwright)

1. Unduh template Konsultan dan Konstruksi; nama sheet sesuai.
2. File contoh valid untuk masing-masing kategori. Setelah posting, project tampil dengan progres, termin, invoice, dan Kurva S yang benar.
3. File berisi error (master tidak ada, nomor dobel, termin ≠ 100%, angka tidak cocok) → status Tidak Valid, pesan menunjuk sheet dan baris yang tepat.
4. Dua file dengan nomor invoice sama dalam satu batch → yang kedua ditolak.
5. Error paksa saat posting → status Gagal dan tidak ada sisa data di tabel utama.
6. Batalkan Impor menghapus semua yang dibuat; ditolak bila project sudah punya transaksi baru.
7. Setelah import, invoice baru dari aplikasi tetap memakai nomor dari `GenerateCodeService` tanpa bentrok.

File contoh disimpan di `tests/e2e/fixtures/`.

## 9. Perkiraan kerja

| Bagian | Hari |
| --- | --- |
| Tabel penampung, model, setting | 0,5 |
| Template Excel dibuat PHP (2 kategori, petunjuk, dropdown) | 1,5 |
| Pembaca sheet ke penampung | 1 |
| Sheet master Klien, Kontak, Item, Satuan dan aturan kodenya (M11) | 1,5 |
| Validasi (§6) dan pesan error per baris | 3 |
| Halaman import: unggah, pratinjau, runner `wire:poll`, kunci | 2 |
| Posting ke tabel utama per kategori | 2,5 |
| Batalkan Impor | 1 |
| Test E2E, file contoh, perbaikan | 2 |
| Uji coba dengan contoh data asli klien | 1 |
| **Total** | **16 hari kerja** (perkiraan aman internal; di penawaran ±1,5 minggu dengan bantuan AI) |

Belum termasuk merapikan data lama milik klien. Data yang ditolak validasi diperbaiki oleh klien atau tim Sanitra di Excel-nya.

## 10. Pertanyaan terbuka

| No | Pertanyaan | Usulan |
| --- | --- | --- |
| Q1 | Bagaimana bila data lama memakai nomor di **bulan go live**? Penghitung nomor sistem mulai dari 0001 per bulan, jadi akan bentrok dengan nomor lama di bulan itu. | Validasi menolak nomor lama di bulan berjalan atau sesudahnya, sehingga penghitung sistem tetap tidak disentuh (M6). Alternatifnya: sekali setelah import, penghitung bulan itu disetel ke nomor tertinggi data lama. |
| Q2 | Apakah di data lama ada invoice yang **dibayar dicicil**? Aplikasi sekarang mewajibkan satu pembayaran sebesar total invoice. | Minta contoh dulu. Bila ada, izinkan beberapa pembayaran Confirmed selama jumlahnya sama dengan grand total. |
| Q3 | Berapa jumlah project lama, dan berapa yang Konsultan vs Konstruksi? | Menentukan apakah perlu fitur unggah banyak file sekaligus atau cukup satu per satu. |
| Q4 | Perlukah kendala (issue) lama ikut diimpor? | Tidak. Kendala yang masih terbuka dicatat manual setelah import. |
| Q5 | Project Konstruksi yang planning-nya pernah direvisi: perlu semua versi atau cukup versi terakhir? | Cukup versi terakhir sebagai versi 1 Final. Kurva S akan membandingkan dengan versi itu. |
