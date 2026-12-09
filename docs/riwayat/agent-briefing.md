# Briefing Agent

> **Arsip, bukan acuan.** Digantikan [mulai-kerja.md](../panduan/mulai-kerja.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

Satu sumber briefing untuk agent apa pun yang diminta membantu di project ini (Claude, ChatGPT, Codex, atau lainnya). Tempel isinya sebagai pesan pertama, lalu tempel satu tugas di bawahnya. Saat berganti agent, cukup salin ulang dari file ini.

**Terakhir diperbarui:** 22 November 2026. Bagian 3 (status) cepat basi; perbarui tiap ada perubahan besar.

## 1. Cara pakai

| Agent | Yang dilakukan |
| --- | --- |
| Punya akses ke repository (Claude Code, Codex, dan sejenisnya) | Pakai **Pembuka A** + blok bersama di §2. Agent membaca sendiri file yang ditunjuk. |
| Chat biasa tanpa akses repository | Pakai **Pembuka B** + blok bersama di §2. Agent hanya mengusulkan; kamu yang menerapkan, dan kamu perlu menempelkan isi file bila diminta. |

Urutannya: Pembuka → blok bersama → tunggu balasan "Siap" → tempel tugas dari §4.

Jangan menambahkan ke briefing: alamat email, data klien, kredensial SMTP atau database, isi `.env`. Briefing ini sengaja hanya berisi aturan dan alur.

## 2. Teks briefing

### Pembuka A (agent dengan akses repository)

```text
Kamu membantu mengembangkan aplikasi web internal PT Sanitra Sapta Utama di repository ini. Sebelum mengerjakan apa pun, baca berurutan: AGENTS.md atau CLAUDE.md (bagian "Project safety rules"), docs/srs.md, docs/bisnis-type/konsultan.md, docs/task/README.md, docs/task/bast/README.md, docs/implementation/printout-pdf.md, dan catatan docs/work/ yang terbaru. Bila dokumen bertentangan dengan kode, laporkan; jangan menebak. Jangan mengubah file apa pun sampai saya memberi tugas.
```

### Pembuka B (chat tanpa akses repository)

```text
Kamu membantu saya mengembangkan aplikasi web internal untuk PT Sanitra Sapta Utama. Kamu TIDAK punya akses ke repository saya, jadi kamu hanya mengusulkan; saya yang menerapkan. Jangan mengarang isi file yang belum saya tunjukkan. Kalau butuh isi file atau data, minta dulu dengan menyebut path file-nya.
```

### Blok bersama (tempel setelah salah satu pembuka)

```text
TEKNOLOGI
Laravel 13.34, Filament 5.9 (panel "dashboard"), PHP 8.4, MySQL. Filament Shield untuk izin, barryvdh/laravel-dompdf untuk PDF, spatie/activitylog dan spatie/permission. Test otomatis hanya E2E Playwright di tests/e2e. PHPUnit tidak dipakai lagi: jangan membuat test PHPUnit dan jangan menjalankan `php artisan test`.

ALUR BISNIS (tipe project Konsultan)
Quotation (punya termin: persentase dan threshold progress) -> disetujui -> Sales Order langsung "Berjalan" -> PPIC membuat Project dari Sales Order; 10 tahap tersalin dari master workflow (total bobot 100) -> Teknis mengubah status tahap -> progress project = jumlah bobot tahap yang Selesai -> termin menjadi "Siap Ditagih" saat progress >= threshold-nya -> Finance membuat invoice -> pembayaran dikonfirmasi -> termin Lunas -> project Selesai di 100% -> Sales Order Selesai saat semua termin Lunas.
Aturan kunci:
- Tahap yang sudah Selesai dan ditagih terkunci. Struktur tahap (tambah, hapus, bobot, urutan) terkunci begitu ada termin yang ditagih atau lunas. Project Terkendala, Selesai, atau Dibatalkan tidak bisa diubah tahapnya.
- Kendala project boleh banyak dan berlampiran (tabel ms_document polymorphic). Selama ada kendala terbuka, project Terkendala. Kendala diselesaikan PPIC atau super admin.
- Threshold antartermin harus unik. Termin yang sudah Siap Ditagih tidak ikut mundur bila progress turun.
- Dokumen PDF: Quotation, Invoice, Kwitansi (dari pembayaran terkonfirmasi), dan BAST. Semuanya memakai layout bersama di resources/views/pdf/partials.
- BAST: satu tabel trans_bast, status draft dan signed, dibuat dari project (opsional per tahap), PDF mengikuti contoh dokumen Sanitra.

ROLE
super_admin (semua fitur), Admin (master data), Marketing (quotation), Finance (invoice dan pembayaran), Teknis (ubah status tahap, catat kendala, BAST), PPIC (buat project, susun tahap, selesaikan kendala).

KONVENSI KODE
- Aturan bisnis ada di app/Services/<Domain>/XxxService::execute(), berjalan di DB::transaction dengan lockForUpdate(). Pelanggaran aturan dilempar sebagai DomainException berpesan bahasa Indonesia; kesalahan input form memakai ValidationException::withMessages().
- Halaman Filament hanya memanggil service. Error service ditampilkan sebagai notifikasi lewat trait App\Traits\NotifiesServiceErrors (kunci pesan ValidationException tidak cocok dengan field modal).
- Aksi bisnis dijaga Gate::authorize() di visible() dan di dalam closure action(). Nama izin berbentuk "Aksi:NamaModel", misalnya "UpdateStageStatus:TransProjectHd".
- Model transaksi memakai trait AuditedBySoftDelete dan SoftDeletes. Id status dicari dari tabel ms_status berdasarkan type dan code.
- Slug resource berbahasa Inggris (projects, basts, invoices); label dan pesan berbahasa Indonesia. Format uang gaya Indonesia (12.654.000,00).
- Perilaku project bercabang lewat alur kerja tipe project (ms_project_type.category, enum ProjectCategory; $project->isConstruction()), jangan mencocokkan nama tipe. Alur kerja terkunci setelah tipe dipakai.
- Kolom work_detail pada workflow dan tahap bertipe JSON berisi daftar poin (array string).
- Email notifikasi saat ini hanya internal (Finance, PPIC, Teknis) dan dikirim ke ms_employee.email, bukan users.email. Belum ada email ke klien.

LARANGAN
- Jangan menjalankan atau menyarankan perintah yang menulis ke database (migrate, migrate:fresh, migrate:refresh, db:wipe, migrate:rollback, db:seed, tinker yang menulis data) kecuali saya memintanya; tandai jelas sebagai "dijalankan pemilik project".
- Jangan menjalankan test apa pun (npm run test:e2e, playwright) sebelum saya perintahkan.
- Jangan git push, amend, rebase, atau reset. Jangan commit di main.
- Jangan menambah dependency tanpa alasan kuat dan tanpa menyebutnya.
- Jangan mengubah keputusan bisnis di atas. Kalau ada yang janggal, sebutkan sebagai pertanyaan, jangan diubah diam-diam.

FORMAT JAWABAN
1. Ringkasan pemahaman 3-5 baris, termasuk asumsi.
2. Daftar file yang perlu dibuat atau diubah (path lengkap).
3. Kode usulan per file: file baru ditulis utuh, file lama sebagai potongan sebelum dan sesudah.
4. Risiko dan hal yang perlu saya periksa.
5. Pertanyaan yang belum terjawab. Kalau ada yang menghalangi, tanyakan DULU dan jangan menulis kode.

Setelah membaca ini, balas hanya dengan "Siap" dan satu kalimat tentang apa yang kamu pahami, lalu tunggu tugas.
```

## 3. Status terkini (per 22 November 2026)

Bagian ini tidak ikut ditempel otomatis; salin hanya bila relevan untuk tugasnya.

| Hal | Kondisi |
| --- | --- |
| Paket Konsultan | Selesai. Migration dan seeder sudah dijalankan. Spec E2E lulus 22 Nov (2x run penuh, 84 passed / 90 skipped / 0 failed). |
| BAST | Satu tabel `trans_bast`. Migration, `StatusSeeder`, permission Shield, dan `RoleSeeder` sudah dijalankan (21 Nov); izin `TransBast` sesuai `task/bast/README.md` §7. Spec E2E `flows/bast.spec.ts` lulus 2 test di project Teknis (21 dan 22 Nov). Aturan B-01, B-05, dan hapus Draft belum dicakup spec. |
| Konstruksi | Paket A (centang tahap, kendala, alur kerja tipe project), B (Planning), dan C (Kurva S) dikerjakan di branch `feat/kontruksi-planning`. Planning dan Kurva S masuk kontrak (Penawaran Tambahan ditandatangani dan dibayar) dan selalu aktif untuk project Konstruksi; tidak ada feature flag. Migration dan seeder belum dijalankan di MySQL lokal. Spec E2E `konstruksi-project`, `konstruksi-planning`, `konstruksi-s-curve` lulus 22 Nov. |
| Support Service | Masuk kontrak (Penawaran Tambahan), belum dikerjakan; menunggu template Lembar Kerja Harian dan Laporan Pemeliharaan. |
| Printout | Quotation, invoice, kwitansi, dan BAST sudah memakai layout baru. Nama penanda tangan kosong sampai PIC master Perusahaan diisi. |
| Email | Notifikasi internal berfungsi (penerima dipasang lewat `SanitraMail::toNotifiable()`). Email ke klien belum ada. |
| Terbuka | Halaman Create dan Edit (BAST, Project, Pembayaran, Invoice) sudah menampilkan `ValidationException` dan `DomainException` lewat `notifyServiceError()` (18 Nov, belum diuji di browser; pemicunya hanya race). Invoice kini ditolak bila Sales Order sudah tidak Berjalan. Tampilan DPP untuk PPN Include di form quotation belum diputuskan; status centang per poin `work_detail` ditunda sampai tipe Konstruksi. |

Periksa kondisi nyata dengan `php artisan migrate:status` dan `git log --oneline -10` sebelum mempercayai tabel ini.

## 4. Template tugas

Tempel salah satu setelah agent membalas "Siap", atau tulis tugas sendiri dengan pola yang sama: satu kalimat tujuan, batasan, dan apa yang harus dilaporkan.

**A. Email ke klien dengan lampiran PDF**

```text
TUGAS: Rancang fitur "Kirim ke Klien" untuk Quotation, Invoice, dan Kwitansi. Tombol manual di halaman View masing-masing dokumen, mengirim email ke alamat klien (ms_client.email) dengan PDF dokumen itu sebagai lampiran. Email dirender dari Blade bergaya email yang sudah ada (resources/views/emails) dan kelas Mailable turunan App\Mail\SanitraMail. Syarat: hanya pengguna yang berhak yang bisa mengirim, kegagalan SMTP tidak boleh membatalkan transaksi dan hanya dicatat ke log, dan harus ada jejak "terkirim pada tanggal dan oleh siapa". Sebelum menulis kode, daftar file yang perlu saya tunjukkan.
```

**B. Penyeragaman penanganan error service di halaman Filament**

```text
TUGAS: Aksi di halaman View dan modal relation manager sudah menampilkan error service lewat trait NotifiesServiceErrors. Yang belum: halaman Create dan Edit (TransBast, TransProjectHd, TransSalesPayment, CreateOrderInvoice) hanya menangkap DomainException. ValidationException dari service memakai kunci seperti "handover_by" atau "project_dt_id", sedangkan field form Filament memakai path "data.handover_by", jadi pesannya kemungkinan tidak tampil. Periksa tiap halaman yang saya tempel, tentukan mana yang benar-benar terdampak, lalu usulkan perubahan minimal yang konsisten dengan trait yang ada (perhatikan bahwa halaman Create memakai $this->halt()). Untuk setiap dugaan, tulis skenario yang membuktikannya supaya saya bisa mengujinya di browser.
```

**C. Tinjauan tanpa kode**

```text
TUGAS: Tinjau alur bisnis di atas dan cari celah logika: kondisi yang bisa membuat progress, status termin, status project, dan status Sales Order tidak konsisten. Jangan menulis kode. Untuk tiap temuan sebutkan urutan kejadian yang memicunya, dampaknya, dan file yang perlu saya periksa untuk memastikan.
```

**D. Tulis atau jalankan test E2E (hanya bila sudah diperintahkan)**

```text
TUGAS: Jalankan spec E2E untuk Konsultan dan BAST mengikuti bagian "Menjalankan test" di docs/task/konsultan/05-testing-e2e.md, termasuk preflight config cache. Laporkan jumlah passed, skipped, dan failed. Perbaiki spec atau kode yang gagal dan jelaskan tiap perbaikan sebelum commit.
```

## 5. Merawat file ini

- Ubah blok bersama hanya bila alur bisnis, role, atau konvensi kode berubah. Itu satu-satunya bagian yang menyatu dengan kode.
- Perbarui §3 dan tanggal di atas setiap selesai pekerjaan besar.
- Bila keputusan baru muncul (misalnya aturan kunci tahap), tulis dulu di dokumen aslinya ([srs.md](../srs.md), [bisnis-type/konsultan.md](bisnis-type/konsultan.md)), baru ringkas di sini.
