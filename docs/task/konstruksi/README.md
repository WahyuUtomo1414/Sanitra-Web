# Task — Project Konstruksi

**Acuan bisnis:** [bisnis-type/konstruksi.md](../../riwayat/bisnis-type/konstruksi.md) · **Aturan umum:** [task/README.md](../README.md) · **Kedudukan SRS:** [srs.md](../../srs.md) · **Pola yang ditiru:** paket [konsultan/](../konsultan/README.md)

**Status:** Paket A dikerjakan di branch `feat/kontruksi`. Paket B dan C termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag. Spec E2E Konstruksi (alur dasar, Planning, Kurva S) lulus 22 November 2026, dua run penuh berturut-turut hijau.

Paket ini menambah tipe project Konstruksi di atas kode Konsultan. Hampir semua mesin Konsultan dipakai ulang (progress, Ready to Bill, invoice, kunci tahap, kendala project, penutupan otomatis); yang baru adalah checklist tahap.

## Ruang lingkup

**Yang dikerjakan: paket A (alur dasar), B (Planning), dan C (Kurva S)**, yaitu semua bagian bertanda **[A]**, **[B]**, dan **[C]** di file 00–06.

**Paket B (Planning) dan C (Kurva S) termasuk kontrak (Penawaran Tambahan SQ/2026/11/0001 ditandatangani dan DP dibayar), dikerjakan 21 November 2026 di branch `feat/kontruksi-planning`, aktif untuk semua project Konstruksi tanpa feature flag.** Keputusan sebelumnya ("tidak jadi", lalu "di balik flag") sudah tidak berlaku; flag `App\Support\Features` dihapus. Lihat [bisnis-type/konstruksi.md](../../riwayat/bisnis-type/konstruksi.md) §1.

| No | File | Isi | Dikerjakan |
| --- | --- | --- | --- |
| 0 | [00-prasyarat.md](00-prasyarat.md) | Alur kerja tipe project (kolom `category`), workflow Konstruksi (§1, §2) | Ya |
| 1 | [01-model-migration.md](01-model-migration.md) | Kolom checklist (§1, §6) | Ya, termasuk tabel planning (§2–§6 [B]) |
| 2 | [02-service-flow.md](02-service-flow.md) | Service centang, penyesuaian service Konsultan (§2) | Ya, termasuk §3 planning |
| 3 | [03-filament-resource.md](03-filament-resource.md) | Tahap checklist, kendala (§1, §2 bagian [A], §5, §6) | Ya, termasuk halaman Planning ([B][C]) |
| 4 | [04-kurva-s.md](04-kurva-s.md) | Kurva S | Ya |
| 5 | [05-permission-notifikasi.md](05-permission-notifikasi.md) | Izin, notifikasi, dashboard | Ya; stat project terlambat dilewati |
| 6 | [06-testing-e2e.md](06-testing-e2e.md) | Spec E2E §1–2; menjalankannya menunggu perintah | Ya, termasuk §3–4 (belum dijalankan) |

Jangan dikerjakan paralel dengan paket lain (file bersama: `StatusSeeder`, `StatusType`, `RoleSeeder`, `config/filament-shield.php`, `ProjectSeeder`).

## Ringkasan hasil yang diharapkan

1. Quotation bertipe Konstruksi berjalan sampai project seperti Konsultan; 11 tahap tersalin dari workflow Konstruksi.
2. Teknis/PPIC mencentang tahap dengan tanggal selesai; batal centang wajib alasan.
3. Progress, termin, invoice, kunci tahap, dan penutupan otomatis mengikuti mesin Konsultan.
4. Kendala project (`trans_project_issue`) berlaku penuh: project Terkendala membekukan centang sampai kendala terakhir diselesaikan PPIC.
5. BAST I dan BAST II dibuat dari modul BAST yang sudah ada.

## Keputusan

Keputusan dan pertanyaan terbuka ada di [bisnis-type/konstruksi.md](../../riwayat/bisnis-type/konstruksi.md) §6 dan §7. Pertanyaan no. 8 (simpan perubahan tahap ke master workflow) menunggu jawaban; jangan dikerjakan sebelum diputuskan. Bila menemukan hal yang belum tercakup, berhenti dan tanyakan.

## Di luar paket ini

- Revisi baseline planning (versi 2 dst., KS-14).
- Distribusi rencana manual per minggu, progress parsial per tahap.
- Checklist per poin detail pekerjaan. **Diganti 29 November 2026** oleh sub-pekerjaan bertingkat: [konstruksi-bertingkat/](../konstruksi-bertingkat/README.md).
- Bobot tahap yang dihitung dari BOQ.
- Support Service.
