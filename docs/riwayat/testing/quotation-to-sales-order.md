# Test E2E — Quotation sampai Sales Order

> **Arsip, bukan acuan.** Digantikan [testing-e2e.md](../../panduan/testing-e2e.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

**Status per 21 November 2026:** spec `tests/e2e/flows/umum/quotation-to-so.spec.ts` ada, 3 test. Versi pertama (model DP) hijau 8 November. Spec ditulis ulang 15 November saat DP wajib dihapus, dan versi sekarang **belum pernah dijalankan**.
**Cakupan:** skenario Marketing mencakup `Draft`, `Sent`, `Rejected`, revisi kembali ke `Draft`, `Approved` hingga Sales Order terbentuk, dan penolakan threshold ganda.
**Acuan:** [strategi alur bisnis](business-flow-strategy.md), [bisnis-type/konsultan.md](../bisnis-type/konsultan.md) (aturan S-01 dan S-02), [alur Quotation](../bisnis-flow/quotation.md), [keamanan testing](../../testing-safety.md).

## 1. Batas skenario

Spec dijalankan sebagai **Marketing** (`chromium-marketing`); project lain di-skip. Skenario berhenti setelah Sales Order terbentuk berstatus Berjalan. Pembuatan project, invoice, dan pembayaran dicakup `flows/konsultan/*.spec.ts`.

Test ini memakai server E2E `127.0.0.1:8011` dengan SQLite sementara dari `tests/e2e/start-server.sh`. Sebelum menjalankannya, ikuti preflight di [testing-safety.md](../../testing-safety.md) §3.1. Jangan arahkan test mutasi data ke server aplikasi biasa atau MySQL `sanitra`.

## 2. Data skenario

Data dibuat oleh helper `createDraftQuotation()` di `tests/e2e/flows/helpers/quotation-helpers.ts`.

| Data | Nilai | Alasan |
| --- | --- | --- |
| Klien | Klien aktif baru lewat modal **Tambah Klien** di form Quotation, nama dan email unik per run | Sekalian menguji pembuatan Klien dari form Quotation |
| Tipe Proyek | `Konsultan` | Disediakan aktif oleh `ProjectSeeder`; perusahaan penerbit terisi dari tipe proyek |
| Item | `Jasa Survei IPAL`, unit `Hari`, jumlah `2`, harga `Rp 1.000.000`, diskon `0`, `Tanpa PPN` | Grand total yang diharapkan `Rp 2.000.000` |
| Termin 1 | `Termin Awal`, `40%`, threshold `20%` | Nilai yang diharapkan `Rp 800.000`, status SO `Menunggu` |
| Termin 2 | `Pelunasan`, `60%`, threshold `100%` | Nilai yang diharapkan `Rp 1.200.000`, status SO `Menunggu` |

Tidak ada termin DP. Threshold `0%` boleh dipakai sebagai termin biasa, tetapi tidak diwajibkan. Semua termin di Sales Order mulai dari `Menunggu`; termin threshold `0%` baru menjadi `Siap Ditagih` saat project dibuat.

Cari Quotation dan SO berdasarkan **nomor Quotation yang dibuat test**, bukan baris pertama tabel atau ID tetap. Nilai harapan ditulis dari input, bukan dihitung dengan helper aplikasi.

## 3. Test di spec

### 3.1 Threshold progress duplikat ditolak (S-02)

Quotation Draft dengan satu termin threshold `20%`; menambah termin kedua dengan threshold `20%` menampilkan pesan `Threshold progress sudah dipakai termin lain.`

### 3.2 Quotation Ditolak tidak menghasilkan Sales Order

Buat, kirim, lalu **Tolak** (`Ya, tolak`). Status menjadi **Ditolak**; tautan Ubah Detail, tombol Revisi, dan Setujui Penawaran tidak tersedia; pencarian nomor Quotation di daftar Sales Order kosong.

### 3.3 Revisi lalu disetujui menghasilkan satu Sales Order (S-01)

| Langkah UI | Pemeriksaan |
| --- | --- |
| Buat Quotation dan kirim | Status `Dikirim` |
| Klik `Revisi`, konfirmasi `Ya, revisi` | Status kembali `Draft`, nomor sama, tautan Ubah Detail muncul |
| Ubah Catatan, simpan, kirim ulang | Catatan revisi tampil; belum ada SO untuk nomor ini |
| Klik `Setujui Penawaran`, konfirmasi `Ya, setujui` | Status `Disetujui`; Ubah Detail, Revisi, Setujui hilang |
| Cari nomor Quotation di `/dashboard/sales-orders` | **Tepat satu** SO, nomor SO terisi, status `Berjalan`, total `Rp 2.000.000` |
| Buka detail SO | Nomor Quotation, klien, `PT Sanitra Sapta Utama`, `Konsultan`, `Tanpa PPN`, dan catatan revisi tampil |
| Tab **Item Sales Order** | Satu baris: unit, jumlah `2`, harga `Rp 1.000.000`, diskon `Rp 0`, total `Rp 2.000.000` |
| Tab **Skema Termin** | `Termin Awal` `Menunggu` `Rp 800.000`; `Pelunasan` `Menunggu` `Rp 1.200.000` |

Label status mengikuti enum: Quotation `Sent` = **Dikirim**, `Approved` = **Disetujui**, `Rejected` = **Ditolak**; SO `open` = **Berjalan**; termin `pending` = **Menunggu**, `ready_to_bill` = **Siap Ditagih**.

## 4. Assertion yang paling penting

1. **Transisi Quotation:** `Draft → Sent → Rejected`, dan `Draft → Sent → Draft → Sent → Approved`. Revisi mempertahankan nomor Quotation.
2. **Efek otomatis:** SO belum ada sebelum approval, lalu ada **satu** SO berstatus Berjalan setelah approval. Tidak ada aksi buat SO manual di UI.
3. **Salinan data:** header dan item SO sama dengan Quotation sumber.
4. **Termin:** keduanya `Menunggu` dengan nominal `Rp 800.000` dan `Rp 1.200.000`.
5. **Kunci setelah approval:** Quotation `Disetujui` tidak menawarkan aksi edit atau revisi.

## 5. Catatan implementasi

- `CreateTransSalesQuotationHd` mengarahkan hasil create ke halaman **Edit**, tempat item dan termin dikelola.
- `QuotationReadinessService` mensyaratkan minimal satu item, total termin tepat `100%`, dan threshold antartermin unik sebelum tombol Kirim tersedia. Syarat "tepat satu DP threshold 0%" sudah dihapus 15 November 2026.
- `ApproveQuotationService` memanggil `CreateSalesOrderFromQuotationService` dalam satu transaksi; SO dibuat berstatus `open` dan semua termin `pending`.
- Slug Sales Order adalah `/dashboard/sales-orders`.
- Modal Filament dicari dengan `.fi-modal.fi-modal-open`, bukan `getByRole('dialog').filter({ visible: true })` (lihat [playwright-strategy.md](playwright-strategy.md) §2.4).

## 6. Celah yang belum dicakup

- BR-01: kirim dengan total termin bukan 100% atau tanpa item (tombol Kirim hilang dan pesan muncul).
- BR-11 penuh: tombol item dan termin hilang saat Dikirim, dan `goto(editUrl)` menghasilkan 403.
- Role negatif: Finance, Teknis, dan PPIC tidak bisa Kirim, Setujui, atau Tolak.
- Klik ganda Setujui tidak membuat SO kedua.
