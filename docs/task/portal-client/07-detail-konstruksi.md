# 07 — Detail Project Konstruksi: Gantt dan Kurva S

Bagian yang paling diminta klien. Acuan: README §4 (Detail Project, Konstruksi), §1, Q1, Q2.

## Tujuan

Klien Konstruksi melihat Gantt, Kurva S (rencana vs realisasi), dan tahap bertingkat dengan angka yang **sama persis** dengan yang dilihat tim internal, serta bisa mengunduh PDF Kurva S.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Filament/Client/Resources/Projects/Pages/ViewProject.php` | Bagian Konstruksi |
| `app/Filament/Client/Widgets/ClientProjectGantt.php` + view (baru) | Gantt read-only |
| `app/Filament/Client/Widgets/ClientProjectSCurveChart.php` (baru) | Kurva S |
| Route/aksi unduh PDF Kurva S di panel `client` | PDF |
| `app/Providers/Filament/ClientPanelProvider.php` | Render hook script Gantt bila perlu |

## Langkah

1. **Gantt:** data dari `App\Services\Project\BuildStageGanttService` (sama dengan `dashboard`). Tampilan boleh memakai ulang `resources/views/filament/resources/trans-project-hds/gantt.blade.php` hanya bila view itu tidak memuat tombol ubah/seret; bila memuat, buat view portal yang read-only. Bisa digeser ke samping di HP (container `overflow-x: auto`), header tahap menempel.
2. **Kurva S:** data dari `App\Services\Project\BuildProjectSCurveService`, chart mengikuti `TransProjectHds/Widgets/ProjectSCurveChart.php` (rencana vs realisasi). Widget portal menerima project yang sudah lolos scope, bukan ID mentah dari request.
3. **Unduh PDF Kurva S:** data dari `App\Services\Project\ProjectSCurvePdfDataService`, template PDF sama dengan internal. Aksi unduh mengecek scope lagi (404 untuk project lain). Bila template PDF memuat nilai kontrak atau data keuangan, sembunyikan bagian itu di versi portal (Q1).
4. **Tahap dan sub-pekerjaan:** nomor `1`, `1.1` (`displayNumbers()`), nama, bobot efektif, status, tanggal rencana dan selesai. Read-only.
5. Hanya tampil bila `$project->isConstruction()`; Konsultan tetap memakai bagian task 06.
6. Planning Draft tidak ditampilkan; Gantt dan Kurva S hanya dari planning Final/pelaksanaan, sama seperti internal. Bila project belum punya planning Final, tampilkan pesan "Jadwal belum tersedia".

## Selesai bila

- Untuk satu project Konstruksi, persentase Kurva S per minggu dan bar Gantt di portal sama dengan di `dashboard`.
- PDF Kurva S terunduh dari portal; unduhan project klien lain → 404.
- Gantt bisa digeser di 375×812 tanpa merusak tata letak halaman.

## Cara uji

- Buka project Konstruksi yang sama berdampingan di `/dashboard` dan `/portal`, bandingkan angka.
- Uji di Chromium dan WebKit (klien bisa memakai iPhone).
- E2E task 10 butir 2.

## Hasil (15 Desember 2026)

- Ringkasan Kurva S (rencana, realisasi, deviasi, tanpa termin), grafik `ClientProjectSCurveChart` (turunan `ProjectSCurveChart` tanpa dataset "Periode kendala") di bawah ringkasan, Gantt memakai view internal dalam mode baca dengan penanda kendala dibuang (`BuildClientPortalProjectService::gantt()` dan parameter baru `$hideIssues` di `gantt.blade.php`), dibungkus kontainer yang bisa digeser.
- Tombol **Unduh PDF Kurva S**: cek scope lagi, lalu `ProjectSCurvePdfDataService::execute($project, forClient: true)`. Versi portal tanpa tabel "Kendala project", tanpa keterangan "Terkendala", dan SVG tanpa arsiran/legenda kendala (`SCurveSvgRenderer` dapat parameter `$showIssues`). PDF internal tidak berubah.
- Diuji di server SQLite dengan `DemoKonstruksiSeeder`: Gantt, ringkasan (rencana 66,87%, realisasi 53,33%, deviasi −13,54%), dan grafik tampil; PDF portal ter-render (`%PDF-`) tanpa bagian kendala, PDF internal tetap memuatnya.
