# Task — Project Konsultan

**Acuan bisnis:** [bisnis-type/konsultan.md](../../riwayat/bisnis-type/konsultan.md) · **Aturan umum:** [task/README.md](../README.md) · **Kedudukan SRS:** [srs.md](../../srs.md)

Paket ini membawa alur project Konsultan dari kondisi kode saat ini ke SRS v2.0, ditambah fitur kendala project. Kerjakan berurutan; tiap file bergantung pada file sebelumnya.

| No | File | Isi |
| --- | --- | --- |
| 0 | [00-prasyarat-sales.md](00-prasyarat-sales.md) | Hapus DP wajib; Sales Order langsung Berjalan |
| 1 | [01-model-migration.md](01-model-migration.md) | Migration, model, enum, seeder, factory |
| 2 | [02-service-flow.md](02-service-flow.md) | Service alur project: tahap, status, kunci, kendala, penyelesaian |
| 3 | [03-filament-resource.md](03-filament-resource.md) | Resource Project, tahap, kendala, log monitoring |
| 4 | [04-permission-notifikasi.md](04-permission-notifikasi.md) | Izin per role, notifikasi, dashboard |
| 5 | [05-testing-e2e.md](05-testing-e2e.md) | Spec E2E; menjalankannya menunggu perintah |

## Ringkasan hasil yang diharapkan

**Status per 21 November 2026:** semua file task selesai dan migration sudah dijalankan. Spec E2E belum pernah dijalankan (lihat [05-testing-e2e.md](05-testing-e2e.md) §4).

1. Quotation dapat disetujui tanpa termin DP, dan Sales Order langsung Berjalan.
2. PPIC membuat project dari Sales Order; 10 tahap tersalin dari master workflow beserta detail pekerjaan (JSON, daftar poin).
3. PPIC menyunting struktur tahap selama belum ada termin ditagih; total bobot wajib 100.
4. Teknis atau PPIC mengubah status tahap; progress, log monitoring, dan termin Ready to Bill mengikuti.
5. Kendala project dapat dicatat berkali-kali dengan lampiran (Teknis atau PPIC); project beku selama ada kendala terbuka; kendala diselesaikan PPIC atau super_admin.
6. Project Completed dan Sales Order Selesai terjadi otomatis.

Pembagian role di atas mengikuti keputusan 15 November 2026 (role Admin dan PPIC). File task 03–05 masih memuat teks awal yang menyebut Teknis; bagian pembaruan di tiap file yang berlaku.

## Keputusan yang sudah diambil

Semua keputusan ada di [bisnis-type/konsultan.md §5](../../riwayat/bisnis-type/konsultan.md). Jangan mengambil keputusan bisnis baru; bila ada yang belum tercakup, berhenti dan tanyakan.

## Di luar paket ini

- Checklist tahap, Planning, dan Kurva S (Konstruksi).
- Support Service.
- BAST (paket [bast/](../bast/README.md)).
- `percentage` termin desimal dan kolom `trigger_type`.
