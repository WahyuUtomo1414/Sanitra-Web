# 05 — Gantt dan Ringkasan Project Konstruksi

Disetujui pemilik project (29 November 2026) setelah melihat mockup. Hanya tampilan; tidak ada input jadwal di sini.

![Mockup halaman project Konstruksi dengan Gantt](mockup/05-project-gantt.png)

## 5.1 Header project Konstruksi

- **Baris alur:** Planning final → Pelaksanaan → BAST I → Pemeliharaan → BAST II. Status tiap langkah dibaca dari data yang ada (status planning, progres, BAST bertanda tangan per tahap BAST I/II).
- **4 kartu:** Rencana s.d. minggu ini, Realisasi, Deviasi (warna sesuai kategori deviasi Kurva S yang sudah ada), Termin siap tagih (`n dari m`).

## 5.2 Gantt

Ditempatkan di halaman project Konstruksi (di bawah kartu) dan dipakai ulang di halaman Planning (Draft dan Final).

| Unsur | Sumber |
| --- | --- |
| Baris | Tahap (bisa dilipat) dan sub-pekerjaan, No `1`/`1.1` |
| Kolom | Minggu M1…Mn mengikuti pembagian minggu `SCurveCalculator` (mulai tanggal mulai project) dengan label bulan di atasnya. Pilihan skala Hari/Minggu/Bulan sama dengan grid paket 06 (komponen yang sama, mode baca) |
| Bar rencana | Tanggal daun planning final; bar tahap = min–max anak |
| Bar realisasi | Daun: mulai rencana s.d. `checked_at`; daun belum selesai yang sedang berjalan digambar s.d. hari ini |
| Warna kendala | Daun/tahap yang punya kendala terbuka |
| Garis hari ini | Bila hari ini di dalam rentang |
| Baris kumulatif | Rencana kumulatif per minggu (sama dengan Kurva S) |

Implementasi disarankan: komponen Blade + CSS grid (tanpa pustaka chart), data disiapkan satu service read-only (mis. `BuildProjectGanttService`) agar halaman project dan Planning memakai data yang sama. Klik bar membuka modal Lihat tahap.

## Hasil (29 November 2026)

- `BuildStageGanttService`: `forProject()` (rencana dari tahap pelaksanaan, realisasi dari `checked_at`, baris berjalan digambar s.d. hari ini, kendala terbuka menandai baris dan tahap induknya), `forPlanning()` (rencana saja), dan `summary()` (baris alur + 4 kartu).
- Komponen `filament/resources/trans-project-hds/gantt.blade.php`: CSS + Alpine tanpa pustaka chart. Judul bulan/minggu/tanggal (Minggu merah), skala Hari/Minggu/Bulan, tombol Ke hari ini, tahap bisa dilipat, kolom kiri menempel, garis hari ini, baris Σ kumulatif rencana dan realisasi per minggu (angka dari Kurva S).
- Halaman project Konstruksi: section **Ringkasan Konstruksi** dan **Jadwal Pelaksanaan (Gantt)** di bawah Informasi Project. Langkah BAST I, Pemeliharaan, BAST II dibaca dari tahap bernama demikian.
- Dicek di browser (PRO/26/11/0004): langkah alur, kartu (rencana 38,6%, realisasi 20%, deviasi −18,6% Terlambat, termin 0 dari 4, 1 sudah ditagih), Gantt 11 tahap. Klik bar membuka modal Lihat belum dibuat (cukup lewat tab Tahap).

## Selesai bila

- Project PRO/26/11/0004 menampilkan Gantt rencana vs realisasi dengan bar merah di Bekisting (kendala terbuka).
- Halaman Planning Draft menampilkan Gantt rencana yang langsung berubah setelah tanggal diubah.
- Project Konsultan tidak menampilkan apa pun dari paket ini.
