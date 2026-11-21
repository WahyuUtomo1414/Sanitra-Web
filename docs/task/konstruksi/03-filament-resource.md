# Task 03 — Filament: Tahap Checklist dan Halaman Planning

**Tujuan:** menyediakan UI Konstruksi di resource Project yang sudah ada (`app/Filament/Resources/TransProjectHds/`). Halaman hanya memanggil service dari [02-service-flow.md](02-service-flow.md).

**Acuan:** [implementation/ui-conventions.md](../../implementation/ui-conventions.md), pola `StagesRelationManager` dan trait `App\Traits\NotifiesServiceErrors`. Aksi dijaga `Gate::authorize()` di `visible()` dan di closure `action()`. Sebelum memakai API Filament yang belum ada contohnya di repo (custom resource page, widget di page), jalankan `search-docs` Laravel Boost.

## 1. Tahap pada project Konstruksi [A]

File: `RelationManagers/StagesRelationManager.php`. Satu relation manager untuk dua perilaku; cabang lewat `$this->getOwnerRecord()->isConstruction()`. Jangan menggandakan file.

### 1.1 Kolom tabel

| Konsultan (tetap) | Konstruksi |
| --- | --- |
| Urutan, Nama, Detail, Bobot, **Status** (badge), Mulai, Selesai, Terkunci | Urutan, Nama, Detail, Bobot, **Selesai** (ikon centang hijau / lingkaran abu), **Tanggal Selesai** (`checked_at`), **Dicentang Oleh**, Rencana Mulai–Selesai (satu kolom, `d M` – `d M Y`), Terkunci |

- [x] Kolom Status disembunyikan untuk Konstruksi; kolom checklist disembunyikan untuk Konsultan (`->visible(fn () => ...)`).
- [x] Baris tahap yang dicentang diberi latar lembut (`->recordClasses()`) agar progress terlihat sekilas. Pakai kelas Filament/Tailwind yang ada, jangan hardcode warna (lihat [filament-custom.md](../../filament-custom.md)).
- [x] Di atas tabel (heading/description relation manager): `Progress 45% · 5 dari 11 tahap selesai`.

### 1.2 Aksi baris

| Aksi | Tampil bila | Form | Service |
| --- | --- | --- | --- |
| **Centang Selesai** (ikon `heroicon-o-check-circle`, warna `success`) | Konstruksi, project `on_progress`, tahap belum dicentang, tidak terkunci, izin `UpdateStageStatus:TransProjectHd` | `DatePicker completed_date` (bawaan hari ini, `maxDate(today())`, `native(false)`), `Textarea notes` (opsional) | `CheckConstructionStageService` |
| **Batal Centang** (warna `gray`) | Konstruksi, project `on_progress`, tahap dicentang, tidak terkunci, izin sama | `Textarea reason` (wajib) | `UncheckConstructionStageService` |
| **Override** | Tahap terkunci, project `on_progress`, izin `Override:TransProjectHd` | Konstruksi: `Select` hanya *Belum selesai* / *Selesai* (`live()`); `DatePicker completed_date` "Tanggal Selesai" (bawaan hari ini, `maxDate(today())`, `native(false)`) tampil hanya bila Status = Selesai; `Textarea reason` wajib. Konsultan: form lama tanpa tanggal | `OverrideLockedStageService` (tanggal diteruskan sebagai `$completedDate`) |
| **Detail** | Selalu | Tambah entri Tanggal Selesai, Dicentang Oleh, Rencana Mulai/Selesai untuk Konstruksi | – |

- [x] **Ubah Status** disembunyikan untuk Konstruksi (service juga menolak).
- [x] **Sunting Struktur Tahap**, **Ubah Tahap**, dan **Atur Urutan Tahap** untuk Konstruksi
  Dikerjakan di 03b: `canManageStructure` bernilai false bila flag aktif dan project Konstruksi punya planning (Draft atau Final); service juga menolak (02b). hanya tampil bila project **tidak** punya planning final (KS-08, KS-13).
  Syarat planning final milik paket B (dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, flag `SANITRA_FEATURE_CONSTRUCTION_PLANNING` mati bawaan, dinyalakan setelah quotation baru disetujui). Pada paket A ketiga aksi berlaku sama dengan Konsultan (selama belum ada termin ditagih).
- [x] Semua aksi memakai `NotifiesServiceErrors` dan menahan modal bila service menolak.

### 1.3 Sketsa

```text
Tahap Pelaksanaan                      Progress 45% · 5 dari 11 tahap selesai
┌────┬───────────────────────┬──────┬─────────┬──────────────┬──────────┬──────────────────┬────┬───────────────────┐
│ No │ Tahap                 │ Bobot│ Selesai │ Tgl Selesai  │ Oleh     │ Rencana          │ 🔒 │ Aksi              │
├────┼───────────────────────┼──────┼─────────┼──────────────┼──────────┼──────────────────┼────┼───────────────────┤
│ 1  │ Mobilisasi            │  5%  │   ✔     │ 03 Nov 2026  │ Teknis A │ 01–05 Nov 2026   │ 🔒 │ Detail · Override │
│ 2  │ Persiapan             │  5%  │   ✔     │ 08 Nov 2026  │ Teknis A │ 06–10 Nov 2026   │    │ Detail · Batal    │
│ 3  │ Galian Tanah          │ 10%  │   ○     │ —            │ —        │ 11–20 Nov 2026   │    │ Detail · Centang  │
└────┴───────────────────────┴──────┴─────────┴──────────────┴──────────┴──────────────────┴────┴───────────────────┘
```

## 2. Halaman View Project [A][B][C]

File: `Pages/ViewTransProjectHd.php`.

- [x] [B] (di balik flag) Aksi header **Planning** (ikon `heroicon-o-calendar-days`): tampil bila Konstruksi dan flag aktif; mengarah ke halaman Planning. Badge label: `Planning (Draft)` / `Planning (Final)`.
- [ ] [C] (di balik flag) Aksi header **Kurva S** (ikon `heroicon-o-chart-bar`): tampil bila flag aktif dan `hasFinalPlanning()`; mengarah ke halaman Kurva S.
- [x] [B] (di balik flag) Subjudul halaman bila Konstruksi dengan planning Draft: `'Planning belum difinalisasi. Tahap pelaksanaan dibuat setelah planning final.'` (sejajar dengan subjudul Terkendala yang sudah ada).
- [x] [B] (di balik flag) Relation manager Tahap untuk project tanpa tahap
  Empty state hanya untuk project berplanning; tombol **Buka Planning**. menampilkan empty state: `'Belum ada tahap pelaksanaan'` dengan deskripsi `'Finalisasi planning untuk membuat tahap.'` dan tombol ke halaman Planning.
- [x] [A] Infolist: Tipe Project tampil lewat `MsProjectType::display_name` (nama saja, atau `"{nama} ({alur kerja})"` bila berbeda), menggantikan entri Alur Kerja terpisah.

## 3. Halaman kustom Planning [B]

> **Paket B:** dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, flag `SANITRA_FEATURE_CONSTRUCTION_PLANNING` mati bawaan, dinyalakan setelah quotation baru disetujui.

Halaman resource kustom, bukan relation manager, karena butuh repeater lebar dengan tanggal, ringkasan validasi, pratinjau jadwal, dan tombol Finalisasi dalam satu layar.

- [x] `Pages/ManageProjectPlanning.php` extends `Filament\Resources\Pages\Page` dengan `InteractsWithRecord`; daftarkan di `getPages()`: `'planning' => ManageProjectPlanning::route('/{record}/planning')`.
- [x] Judul: `Planning — {code} {project_name}`. Breadcrumb: Project → {code} → Planning.
- [x] `canAccess`/`mount`: tolak (403) bila bukan Konstruksi, flag mati, atau tanpa izin `View:TransProjectHd`.
  Project Konstruksi tanpa planning (dibuat sebelum flag dinyalakan) → 404.

Catatan pengerjaan 03b: susunan §3.1 dibangun dengan `content()` schema Filament (Section + TextEntry, `Callout` untuk daftar masalah, `EmbeddedSchema` form), tanpa view Blade sendiri, karena kelas Tailwind di luar CSS bawaan Filament tidak terkompilasi (tema tanpa Vite). **Pratinjau jadwal (§3.1 no. 4) dilewati**: opsional dan butuh CSS grid kustom.

### 3.1 Susunan halaman

1. **Kartu ringkasan** (stats, 4 kotak) — dikerjakan: Status planning (badge Draft/Final), Total bobot (`100 / 100`, merah bila ≠ 100), Periode project (`01 Nov 2026 – 28 Feb 2027`), Difinalisasi (nama + waktu, atau `—`).
2. **Daftar masalah** (hanya saat Draft): daftar pesan dari validasi finalisasi yang dihitung ulang setiap simpan, misalnya `Total bobot 95%, harus 100%`, `Tahap 4 belum punya tanggal`. Hijau `Siap difinalisasi` bila kosong. Sumber pesan = method validasi di `FinalizeProjectPlanningService` yang dipisah jadi `missingRequirements(): array` (satu sumber aturan, sama seperti `QuotationReadinessService`).
3. **Form planning**: `Textarea notes`; `Repeater stages` dengan kolom per baris `work_name`, `progress_weight` (suffix `%`), `start_date`, `end_date` (DatePicker `native(false)`, `minDate`/`maxDate` = periode project), `PointListTextarea work_detail` (collapsible), `notes`. Repeater `reorderable()`, `addActionLabel('Tambah Tahap')`, `itemLabel` = `"{n}. {nama} — {bobot}%"`. Seluruh form `disabled()` saat Final.
4. **Pratinjau jadwal** (opsional, read-only): baris per tahap dengan batang horizontal dari tanggal mulai sampai selesai pada grid minggu. Dirender Blade + CSS grid di view halaman, tanpa library JS. Membantu PPIC melihat tumpang tindih sebelum finalisasi. Bila waktu terbatas, lewati; SRS tidak mewajibkannya.

### 3.2 Aksi halaman

| Aksi | Tampil bila | Service | Catatan |
| --- | --- | --- | --- |
| **Simpan Draft** | Draft, izin `ManagePlanning:TransProjectHd` | `SaveProjectPlanningService` | Notifikasi `Planning disimpan.` lalu daftar masalah diperbarui |
| **Finalisasi** (warna `success`) | Draft, `missingRequirements()` kosong, izin sama | `FinalizeProjectPlanningService` | `requiresConfirmation()`, deskripsi: `'Planning akan dikunci sebagai baseline dan 11 tahap pelaksanaan dibuat. Planning final tidak dapat diubah.'` (angka dari jumlah baris). Setelah sukses, redirect ke View Project |
| **Kembali ke Project** | Selalu | – | |

### 3.3 Sketsa

```text
Planning — PRO/26/11/0003 IPAL Pabrik Cikarang                         [Kembali] [Simpan Draft] [Finalisasi]
┌──────────────┬──────────────┬──────────────────────────┬──────────────┐
│ Status       │ Total bobot  │ Periode project          │ Difinalisasi │
│ ● Draft      │ 95 / 100  ✗  │ 01 Nov 2026 – 28 Feb 2027│ —            │
└──────────────┴──────────────┴──────────────────────────┴──────────────┘
⚠ Belum bisa difinalisasi: Total bobot 95%, harus 100% · Tahap 4 belum punya tanggal

Catatan planning [______________________________________________]
┌─ 1. Mobilisasi — 5% ─────────────────────────────────────────────── ↕ ✕ ┐
│ Nama [Mobilisasi        ]  Bobot [ 5 ]%  Mulai [01/11/2026]  Selesai [05/11/2026] │
│ Detail pekerjaan ▸ (2 poin)                                                      │
└──────────────────────────────────────────────────────────────────────────────────┘
┌─ 2. Persiapan — 5% ... ┐
                                            [+ Tambah Tahap]

Pratinjau jadwal           M1   M2   M3   M4   M5   M6 ...
1 Mobilisasi               ███
2 Persiapan                  ███
3 Galian Tanah                 ██████
```

## 4. Form Create Project [B]

> Paket B: dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, flag `SANITRA_FEATURE_CONSTRUCTION_PLANNING` mati bawaan, dinyalakan setelah quotation baru disetujui.

- [x] Saat Sales Order Konstruksi dipilih dan flag aktif, tampilkan teks bantuan: `'Tahap pelaksanaan dibuat setelah planning difinalisasi.'`.
- [x] Setelah create untuk Konstruksi + flag, redirect ke halaman Planning (bukan View), karena itu langkah berikutnya.

## 5. Master Tipe Project [A]

- [x] Form, tabel, infolist `MsProjectType`: field **Alur Kerja** (kolom `category`, terkunci setelah tipe dipakai; lihat [00-prasyarat.md](00-prasyarat.md) §1). Dikerjakan di commit task 00.

## 6. Kendala project pada Konstruksi [A]

`RelationManagers/IssuesRelationManager.php` dan service kendala (`OpenProjectIssueService`, `ResolveProjectIssueService`) dipakai apa adanya. Yang perlu dipastikan:

- [x] Tab **Kendala** tampil untuk project Konstruksi, dengan aksi Catat Kendala (Teknis, PPIC) dan Selesaikan (PPIC, super_admin).
- [x] Pilihan **Tahap terkait** di form Catat Kendala berisi tahap pelaksanaan project Konstruksi (label `"{urutan}. {nama}"`).
- [x] Saat project Terkendala, aksi Centang Selesai dan Batal Centang tersembunyi (selain ditolak service), dan subjudul Terkendala yang sudah ada tampil.
- [x] Kolom **Tahap terkait** di tabel kendala dan log monitoring level project tampil benar untuk Konstruksi.
- [x] Tidak menambahkan status tahap Terkendala untuk Konstruksi; kendala selalu di level project ([bisnis-type/konstruksi.md §3.8](../../bisnis-type/konstruksi.md)).

## Verifikasi

- `php artisan route:clear`, lalu `php artisan route:list --path=dashboard/projects` memuat rute `planning` (dan `kurva-s` setelah task 04).
- `php -l`, Pint.
- Bila migration belum dijalankan, sebutkan di laporan bahwa tampilan belum diperiksa di browser.

## Selesai bila

PPIC dan Teknis dapat menjalankan project Konstruksi lewat checklist; dengan flag aktif, PPIC dapat menyusun, menyimpan, dan memfinalisasi planning dari satu halaman.
