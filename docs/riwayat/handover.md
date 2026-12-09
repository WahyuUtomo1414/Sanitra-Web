# Handover Agent

> **Arsip, bukan acuan.** Digantikan [status.md](../status.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

Serah terima untuk agent berikutnya (Claude, Codex, atau lainnya) yang melanjutkan pekerjaan di repository ini. Baca file ini sampai habis sebelum mengubah apa pun.

**Terakhir diperbarui:** 29 November 2026. Pekerjaan dipetakan ke 3 branch berurutan di atas `main`, belum di-push: `feat/support-service` (11 commit) → `fix/ux-konsultan` (6) → `feat/konstruksi` (16, branch aktif). Merge ke `main` harus urut; semuanya fast-forward. Lanjutkan pekerjaan Konstruksi dan master di `feat/konstruksi`.

## 1. Baca dulu

1. `CLAUDE.md` bagian **Project safety rules**: wajib.
2. [docs/agent-briefing.md](agent-briefing.md): teknologi, alur bisnis Konsultan, role, konvensi kode, dan larangan. §3 di sana per 22 November; status terbaru ada di §3 file ini.
3. [docs/testing-safety.md](../testing-safety.md): prosedur E2E dan recovery.
4. Catatan kerja terbaru di `docs/work/` (yang terakhir `2026-11-24.md`) dan paket task di `docs/task/<area>/`.

Bila dokumen bertentangan dengan kode, laporkan; jangan menebak.

## 2. Aturan kerja

### Keamanan data dan test

- **Jangan pernah** membuat test PHPUnit, menjalankan `php artisan test`, atau `vendor/bin/phpunit`. Pernah menghapus seluruh data MySQL lokal.
- **Jangan pernah** menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `migrate:rollback` di MySQL lokal.
- `migrate` dan `db:seed` di MySQL lokal dijalankan **pemilik project**. Agent cukup menyebutkan perintahnya.
- Tinker yang menulis data hanya boleh di dalam `DB::beginTransaction()` … `DB::rollBack()` untuk pengecekan.
- E2E Playwright **hanya bila diminta**. Saat ini pemilik project sedang fokus kecepatan development: jangan jalankan E2E sampai diminta lagi.
- Preflight E2E (bila diminta):
  - `ls bootstrap/cache/config.php`; bila ada, jalankan `php artisan config:clear`.
  - Port 8011 harus kosong.
  - `git diff --quiet HEAD -- tests/e2e/start-server.sh` harus bersih. **Jangan ubah file itu.**
  - Hitung baris `Connection: mysql` di `storage/logs/laravel.log` sebelum dan sesudah run. Baseline sekarang 3; harus tetap 3.
  - Jalankan dengan `caffeinate -dims` dan `export PATH=/opt/homebrew/opt/php@8.4/bin:$PATH`.

### Lingkungan

- `php` di shell adalah PHP 8.1. Pakai `/opt/homebrew/opt/php@8.4/bin/php` untuk artisan. Warning `herd-84-arm64.sox` saat startup boleh diabaikan.
- Jalankan `vendor/bin/pint --dirty --format agent` setelah mengubah file PHP.
- Setelah menarik perubahan yang menambah halaman Filament, jalankan `php artisan optimize:clear` dan `php artisan filament:clear-cached-components`.
- Aplikasi lokal ada di `http://127.0.0.1:8000/dashboard`. Akun contoh per role dibuat oleh `RoleSeeder`/`SanitraMasterSeeder` (super, admin, marketing, teknis, finance, ppic, operator, supervisor).

### Git

- Perubahan kecil di-commit ke branch yang sedang aktif (sekarang `feat/konstruksi`). Jangan membuat branch baru per tugas kecil dan jangan commit langsung di `main`.
- **Jangan push**, amend, rebase, atau reset tanpa diminta.
- Jangan commit `.env` atau `.claude/launch.json` (konfigurasi panel Browser milik app Claude desktop; tidak dipakai aplikasi).
- Pesan commit berbahasa Indonesia dengan awalan `feat:`, `fix:`, atau `test e2e:`.

### UI

- Modal lihat/detail (schema `ViewAction`, infolist di modal) memakai `Grid::make(2)`:
  - Field pendek (tanggal, status, nama, user) berpasangan dua per baris.
  - Teks panjang (uraian, catatan, notes, lampiran) memakai `->columnSpanFull()`.
  - Contoh: modal Detail di `IssuesRelationManager`.

### Komunikasi

- Jawab pemilik project dalam **bahasa Indonesia**.
- Jangan menulis email, data klien, atau kredensial ke dokumen, commit, atau layanan luar.
- Keputusan bisnis yang janggal diajukan sebagai pertanyaan. Jangan diubah diam-diam.

## 3. Status terkini (27 November 2026)

| Area | Kondisi |
| --- | --- |
| Master data | Diuji manual per role di browser, termasuk import Excel klien dan karyawan. Case negatif belum lengkap; lihat §4. |
| Konsultan | Diuji manual end-to-end per role: quotation → SO → project → invoice dan pembayaran 3 termin → BAST. Perbaikan UX dari pengujian itu sudah masuk (`abfd728`). |
| Konstruksi | Halaman Planning baru diubah dari repeater menjadi tabel + modal (`da9a88e`). Uji manual alur Konstruksi lengkap belum dilakukan. |
| Support Service | Kode lengkap (`e8e163e`). Migration dan seeder sudah dijalankan pemilik project di MySQL lokal. Uji manual di browser belum dilakukan. |
| E2E | Run terakhir (27 Nov, sebelum `da9a88e`): spec yang terdampak lulus 52 passed / 0 failed. Spec planning sekarang **sudah basi**; lihat §4. |

### Perubahan penting di branch ini (urut terbaru)

- **Planning Konstruksi berbentuk tabel** (`ManageProjectPlanning`):
  - Tambah dan Ubah lewat modal. Tanggal kosong terisi periode project.
  - Hapus, urutkan dengan seret (tombol ⇅), tombol **Isi Tanggal Kosong**, dan **Ubah Catatan**.
  - Setiap aksi langsung tersimpan; tombol Simpan Draft sudah dihapus.
  - `SaveProjectPlanningService` sekarang per tahap: `saveStage`, `deleteStage`, `reorderStages`, `saveNotes`. Method `execute` lama dihapus; `fillEmptyDates` dihapus di paket 08 (tanpa isi tanggal otomatis).
  - Pesan tahap tanpa tanggal diringkas menjadi rentang ("Tahap 1–11 belum punya tanggal.").
  - Catatan: `sequence` punya unique `(planning_hd_id, sequence)` yang juga mengenai baris soft delete, jadi `resequence()` memindah semua baris ke angka sementara dulu.
- **Tanggal tahap pelaksanaan:**
  - Bawaannya mengikuti periode project.
  - Bila kosong, terisi otomatis saat status berubah: `on_progress` → tanggal mulai, `completed` → tanggal selesai.
  - Aksi tahap tidak lagi me-reload halaman; yang dikirim event `project-updated`.
- **UX transaksi:**
  - Form project dari SO langsung terisi klien, perusahaan, dan tipe.
  - Tombol "Catat Pembayaran" ada di halaman invoice.
  - Invoice langsung mencentang termin bila hanya satu yang siap ditagih.
  - Modal Ubah Status tahap menampilkan nama tahap.
  - Format tanggal form `d M Y`.
  - Tabel transaksi diurutkan dari yang terbaru.
  - BAST: `handover_by` bawaannya PIC project.
  - Unit item quotation terpilih otomatis bila hanya ada satu.
- **Lainnya:**
  - Activity Log hanya menampilkan aktivitas user yang login; super admin tetap melihat semua.
  - Operator dan supervisor kontrak layanan disaring per jabatan.
  - Import klien mewajibkan email, telepon, dan alamat.
  - Bagian D tidak bisa dipilih di master Daftar Pekerjaan IPAL.
  - Nama index kontrak layanan dipendekkan (batas 64 karakter MySQL).

### Tahap bertingkat Konstruksi (branch `feat/konstruksi-tahap-bertingkat`, 29 November 2026)

Paket 01–06 di [task/konstruksi-bertingkat](../task/konstruksi-bertingkat/README.md) sudah dikerjakan: struktur `parent_id`, tab Tahap Pekerjaan bertingkat, planning bertingkat, checkbox centang + alert, progres dan Kurva S dari bobot efektif, Gantt + kartu ringkasan, grid jadwal, revisi planning, unduh/import Excel, salin planning. Konsultan tidak diubah selain `canViewForRecord` dua relation manager. Belum: migrate kolom revisi (pemilik project), uji manual pemilik project, regenerasi ERD setelah migrate, E2E (paket 07).

## 4. Pekerjaan terbuka

1. **Perbaikan UI Konstruksi.** Ini sedang berjalan; pemilik project memulai dari halaman Planning.
   - Detail Pekerjaan di modal tahap planning sudah memakai repeater "Tambah Poin" (`App\Filament\Forms\Components\PointListRepeater`, dipakai juga oleh tahap pelaksanaan dan Tahap Pekerjaan di Tipe Project). Datanya tetap array JSON. `PointListTextarea` sudah dihapus.
2. **Spec E2E planning basi.** `tests/e2e/flows/helpers/planning-helpers.ts` (`planningItem`, `savePlanning`, `createConstructionProject`), `flows/konstruksi/planning.spec.ts`, dan `flows/konstruksi/kurva-s.spec.ts` masih memakai repeater dan Simpan Draft.
   - Usulan penyesuaian:
     - `createConstructionProject` cukup klik **Isi Tanggal Kosong**.
     - Ubah tahap lewat modal Ubah.
     - Urutan diuji lewat `reorderTable` Livewire.
     - Ganti teks "Tahap 1 belum punya tanggal." menjadi "Tahap 1–11 belum punya tanggal.".
   - Kerjakan saat pemilik project meminta E2E lagi.
   - Resource Workflow Project sudah dihapus (29 Nov). Tahap pekerjaan sekarang relation manager **Tahap Pekerjaan** di halaman Tipe Project (`WorkflowsRelationManager`). Akibatnya `tests/e2e/resources/ms-project-workflow.spec.ts` dan bagian workflow di `trans-project-hd.spec.ts` basi.
   - Katalog item disederhanakan (`ItemSeeder`): 3 item Konsultan, 3 Konstruksi, 2 Support Service, masing-masing dengan `project_category`. "Jasa Survei IPAL" yang dipakai `quotation-helpers.ts` tetap ada.
3. **Uji manual** alur Konstruksi dan Support Service per role di browser.
4. **Case negatif master** yang belum diuji:
   - field wajib kosong
   - threshold dobel
   - grup satu baris tanpa tugas
   - hapus master yang sedang dipakai
   - kunci kategori tipe project
   - email karyawan dobel
   - import bukan xlsx atau lebih dari 5 MB
5. **Data uji Konsultan** masih ada di MySQL lokal (QUO id 4, SO id 4, PRO id 3, invoice 6–8, PAY/26/11/0005–0007, BAST id 2). Belum diputuskan disimpan atau dihapus. Tahap Mobilisasi pada planning PRO/26/11/0004 sempat tersimpan dengan tanggal periode project saat uji.
6. **Menunggu keputusan pemilik project:**
   - push branch dan merge ke `main`
   - memecah commit besar `e8e163e` per task (ditawarkan, belum dijawab)

## 5. Merawat file ini

Perbarui tanggal, HEAD, §3, dan §4 setiap selesai pekerjaan besar atau sebelum berganti agent. Detail harian tetap ditulis di `docs/work/<tanggal>.md`.
