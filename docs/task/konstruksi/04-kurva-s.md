# Task 04 — Kurva S

> **Paket C:** termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag. Semula (keputusan 21 November 2026) Planning dan Kurva S akan dibuat lewat quotation / SO baru sebagai project terpisah. Sudah disetujui: rentang minggu diperpanjang untuk project terlambat, dan periode kendala project ditandai di grafik dan tabel.

**Tujuan:** halaman kustom Kurva S (grafik + tabel per minggu) dan export PDF, sesuai SRS 3.7.4. Bergantung pada planning final (paket B).

**Acuan:** rumus di [bisnis-type/konstruksi.md §4](../../riwayat/bisnis-type/konstruksi.md), [implementation/printout-pdf.md](../../riwayat/implementation/printout-pdf.md) (layout PDF bersama), widget chart yang sudah ada (`app/Filament/Widgets/FinanceRevenueChartWidget.php`).

## 0. Pilihan teknologi (diputuskan 21 November 2026)

| Bagian | Teknologi | Alasan |
| --- | --- | --- |
| Grafik di halaman web | Filament `ChartWidget` (Chart.js bawaan Filament) | Sudah dipakai widget lain; tanpa dependency baru; tooltip, legenda, responsif |
| Kotak ringkasan, tabel per minggu, penanda kendala | Blade + Tailwind dari Filament | Tidak butuh JS |
| Grafik di PDF | SVG yang digambar PHP (`SCurveSvgRenderer`) | DomPDF tidak menjalankan JavaScript |
| Vue / React | **Tidak dipakai** | Menambah tumpukan frontend dan proses build; tidak perlu untuk grafik + tabel |

**Catatan pengerjaan (21 November 2026):** warna garis menyimpang dari §2.1 karena warna `primary` panel Sanitra juga hijau (#166534) sehingga tidak bisa dibedakan dari `success`. Rencana memakai abu (slate) putus-putus, realisasi hijau tegas, di web dan PDF. Garis vertikal minggu berjalan tidak dibuat (butuh plugin annotation); sebagai gantinya label sumbu X minggu berjalan diberi `▲` (web) atau `(kini)` (PDF). Periode kendala di grafik web memakai dataset batang transparan (Chart.js bawaan, tanpa plugin).

Server staging dan production tanpa Node.js; semua pilihan di atas tetap jalan di sana. Lihat [deployment.md](../../riwayat/deployment.md).

## 1. Perhitungan

Dua lapis, supaya rumus mudah dibaca dan diperiksa:

### 1.1 `app/Services/Project/SCurve/SCurveCalculator.php` — murni, tanpa database

- [x] Input: tanggal mulai dan selesai project, daftar tahap rencana `[weight, start, end]`, daftar realisasi `[weight, checked_at]`, tanggal hari ini.
- [x] Output: `SCurveResult` (readonly class) berisi `weeks: list<SCurveWeek>` dan ringkasan.
- [x] `SCurveWeek` (readonly): `number`, `start`, `end`, `plannedWeekly`, `plannedCumulative`, `actualWeekly` (`?float`), `actualCumulative` (`?float`), `deviation` (`?float`), `isCurrent`.
- [x] Rentang minggu mengikuti §4 dan keputusan bawaan pertanyaan terbuka no. 3: diperpanjang sampai maksimum(tanggal selesai project, `checked_at` terakhir, hari ini bila project masih berjalan).
- [x] Rencana: distribusi rata per hari, kumulatif per akhir minggu. Hitung dengan `bcmath` skala 6, tampilkan 2 desimal; kumulatif minggu terakhir rencana = 100 (koreksi sisa pembulatan).
- [x] Realisasi: hanya untuk minggu dengan `start <= today`; minggu berikutnya `null`.
- [x] `checked_at` sebelum tanggal mulai project dihitung di minggu 1.

### 1.2 `app/Services/Project/BuildProjectSCurveService.php`

- [x] `execute(TransProjectHd $project): SCurveResult`. Guard: Konstruksi, punya planning final (`DomainException('Kurva S membutuhkan planning final.')`).
- [x] Ambil tahap rencana dari planning final, realisasi dari `trans_project_dt` berstatus `completed`, lalu panggil kalkulator.
- [x] Read-only, tanpa transaksi dan tanpa lock.

## 2. Halaman kustom `Pages/ProjectSCurve.php`

- [x] Extends `Filament\Resources\Pages\Page` + `InteractsWithRecord`; rute `'kurva-s' => ProjectSCurve::route('/{record}/kurva-s')`.
- [x] Akses: izin `View:TransProjectHd`, Konstruksi, planning final; selain itu 403.
- [x] Judul `Kurva S — {code}`, subjudul `{project_name} · {client}`.

### 2.1 Susunan

1. **Header stats** (4 kotak):
   - `Minggu ke-7 dari 17` (minggu berjalan),
   - `Rencana s.d. minggu ini 52,40%`,
   - `Realisasi 45,00%`,
   - `Deviasi −7,40%` dengan warna dan label: ≥ 0 **Lebih cepat / Sesuai** (`success`), −5 s/d < 0 **Sedikit terlambat** (`warning`), < −5 **Terlambat** (`danger`). Ambang −5 adalah usulan; jadikan konstanta.
2. **Grafik** — widget `ProjectSCurveChart extends ChartWidget`, tipe `line`, dipasang di header widget halaman dengan `record` diteruskan ke widget:
   - Sumbu X: `M1`, `M2`, … (tooltip menampilkan periode `03–09 Nov`). Sumbu Y: 0–100, label `%`.
   - Dataset **Rencana**: garis putus-putus, warna `primary` Filament.
   - Dataset **Realisasi**: garis tegas, warna `success`, berhenti di minggu berjalan (nilai `null` setelahnya, `spanGaps: false`).
   - Garis vertikal tipis di minggu berjalan bila mudah (plugin annotation tidak dipasang; lewati bila butuh dependency baru).
   - `maxHeight` sekitar 360px, responsive.
3. **Tabel per minggu** — Blade table biasa di view halaman (bukan Filament Table, karena data tidak dari query):

| Minggu | Periode | Rencana (minggu) | Rencana kumulatif | Realisasi (minggu) | Realisasi kumulatif | Deviasi |
| --- | --- | --- | --- | --- | --- | --- |
| M1 | 01–07 Nov | 3,50% | 3,50% | 5,00% | 5,00% | +1,50% |

   - Baris minggu berjalan disorot; deviasi negatif merah, positif hijau; minggu yang belum dimulai menampilkan `—` untuk realisasi dan deviasi.
4. **Penanda kendala**: minggu yang beririsan dengan periode kendala project (`issue_date` sampai `resolved_at`, atau sampai hari ini bila masih terbuka) diberi ikon dan keterangan di tabel, serta area arsir tipis di grafik bila bisa tanpa plugin baru. Di bawah tabel, daftar kendala: tanggal, uraian singkat, tahap terkait, lama hari.
5. **Rincian tahap** (bisa dilipat): nama tahap, bobot, rencana mulai–selesai, tanggal selesai aktual, selisih hari (aktual − rencana selesai). Membantu menjelaskan kenapa deviasi negatif.

### 2.2 Aksi header

- [x] **Unduh PDF** (`heroicon-o-arrow-down-tray`): `response()->streamDownload()`, nama file `Kurva-S-{code dengan / diganti -}.pdf`.
- [x] **Kembali ke Project**.

### 2.3 Sketsa

```text
Kurva S — PRO/26/11/0003                                           [Kembali] [Unduh PDF]
IPAL Pabrik Cikarang · PT Contoh Klien
┌───────────────┬────────────────────┬────────────────┬──────────────────────┐
│ Minggu ke-7   │ Rencana s.d. kini  │ Realisasi      │ Deviasi              │
│ dari 17       │ 52,40%             │ 45,00%         │ −7,40%  Terlambat    │
└───────────────┴────────────────────┴────────────────┴──────────────────────┘
100% ┤                                              ╭┄┄┄┄┄┄┄  Rencana (putus-putus)
     │                                     ╭┄┄┄┄┄┄┄╯
 50% ┤                      ╭┄┄┄┄┄┄┄┄┄┄┄┄┄╯   ┌─── Realisasi (tegas)
     │          ╭┄┄┄┄┄┄┄┄┄┄╯ ┌──────────────┘
  0% ┼┄┄┄┄┄┄┄┄┄┄╯─────────────┘
       M1  M2  M3  M4  M5  M6  M7▲ M8 ...                 ▲ = minggu berjalan

Minggu │ Periode     │ Renc/mg │ Renc kum │ Real/mg │ Real kum │ Deviasi
M6     │ 06–12 Des   │  8,10%  │  44,30%  │ 10,00%  │  45,00%  │ +0,70%
M7 ▶   │ 13–19 Des   │  8,10%  │  52,40%  │  0,00%  │  45,00%  │ −7,40%
M8     │ 20–26 Des   │  7,20%  │  59,60%  │    —    │    —     │   —
```

## 3. Export PDF

- [x] Data dari `BuildProjectSCurveService`, disiapkan `ProjectSCurvePdfDataService` + `PdfDocumentDataService` (kop perusahaan, logo base64), mengikuti pola `QuotationPdfDataService`.
- [x] Template `resources/views/pdf/s-curve.blade.php` memakai partial bersama `resources/views/pdf/partials` (styles, header, footer). Kertas **A4 landscape**.
- [x] Isi: identitas project (nomor, nama, client, periode, PIC, planning versi dan tanggal final), ringkasan (minggu berjalan, rencana, realisasi, deviasi), grafik, tabel per minggu, tanggal cetak.
- [x] **Grafik di PDF.** DomPDF tidak menjalankan JavaScript, jadi Chart.js tidak bisa dipakai. Buat `SCurveSvgRenderer` yang menghasilkan SVG (sumbu, grid 0/25/50/75/100, polyline rencana putus-putus, polyline realisasi) dari `SCurveResult`, lalu sisipkan sebagai `<img src="data:image/svg+xml;base64,...">`. **Periksa render SVG di DomPDF 3.1 lebih dulu** dengan satu file contoh; bila hasilnya rusak, ganti dengan grafik batang sederhana dari elemen `<div>` atau `<table>` berukuran persen. Tidak boleh memanggil layanan chart eksternal.
  Diuji 21 November 2026 dengan file contoh di luar repo (DomPDF 3.1.6): polyline, `stroke-dasharray`, `fill-opacity`, dan `text-anchor` ter-render benar; fallback tidak diperlukan.
- [x] Tabel per minggu bisa melebihi satu halaman; header tabel diulang (`thead { display: table-header-group; }`).
- [x] `docs/implementation/printout-pdf.md`: tambah dokumen Kurva S.

## Verifikasi

- Contoh §4 ditelusuri dari kode `SCurveCalculator` dan dijalankan sekali lewat tinker tanpa database (21 November 2026): rencana kumulatif M1–M4 20/60/80/100, realisasi 0/40/40/40 (tahap A dicentang 12 Juli), deviasi M2 −20.
- Hitung manual contoh di bisnis-type §4 (project 4 minggu, tahap A 40 dan B 60) dan cocokkan dengan tabel halaman. Data contoh dibuat di database lokal oleh pemilik project atau lewat E2E (task 06), bukan dengan seeder baru.
- `php -l`, Pint.

## Selesai bila

Halaman Kurva S menampilkan grafik, ringkasan, dan tabel yang cocok dengan rumus, dan PDF-nya dapat diunduh dengan grafik terbaca.
