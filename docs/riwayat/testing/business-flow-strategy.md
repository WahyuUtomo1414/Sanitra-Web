# Strategi Testing — Per Alur Bisnis

> **Arsip, bukan acuan.** Digantikan [testing-e2e.md](../../panduan/testing-e2e.md) pada 9 Desember 2026. Isinya bisa sudah tidak sesuai dengan kode.

Lihat index di [`playwright-strategy.md`](playwright-strategy.md) untuk konteks stack, environment, dan status run terakhir.

Berbeda dari `resource-testing-strategy.md` (testing satu resource secara terisolasi), test di sini **lintas-resource dan lintas-role**, mengikuti state machine riil. Tujuannya memverifikasi bahwa *efek samping otomatis* antar service (SO dibuat saat approval, termin Siap Ditagih saat progress naik, project dan SO Selesai otomatis, dst.) benar-benar terjadi lewat UI. Karena PHPUnit sudah dihapus, E2E adalah satu-satunya jaring untuk aturan ini.

**Acuan alur:** SRS v2.0 lewat [`../bisnis-type/konsultan.md`](../bisnis-type/konsultan.md) (aturan bernomor K-xx dan S-xx). Tidak ada DP wajib: Quotation disetujui langsung membuat SO Berjalan, semua termin mulai Menunggu, dan termin menjadi Siap Ditagih berdasarkan progress project.

## 1. Peta Status Lintas Entitas (acuan assertion)

| Entitas | Status awal | Trigger | Status akhir | Siapa |
|---|---|---|---|---|
| Quotation | Draft | Klik "Kirim Penawaran" | Dikirim (`sent`) | Marketing |
| Quotation | Dikirim | Klik "Setujui Penawaran" | Disetujui (`approved`) | Marketing |
| Quotation | Dikirim | Klik "Tolak" | Ditolak (`rejected`) | Marketing |
| Quotation | Dikirim | Klik "Revisi" | Draft | Marketing |
| Sales Order | (baru) | Quotation disetujui — `CreateSalesOrderFromQuotationService` | Berjalan (`open`) | Sistem |
| Termin | (disalin ke SO) | SO dibuat | Menunggu (`pending`) | Sistem |
| Project | (baru) | Buat Project dari SO Berjalan — `CreateProjectFromSalesOrderService` | Berjalan (`on_progress`), progress 0% | PPIC |
| Termin | Menunggu | Progress project ≥ threshold (termasuk threshold 0% saat project dibuat) — `CheckTermReadyToBillService`, email ke Finance | Siap Ditagih (`ready_to_bill`) | Sistem |
| Tahap | Draft / Berjalan | Ubah Status | Berjalan / Selesai / Terkendala | Teknis atau PPIC |
| Project | Berjalan | Kendala dicatat | Terkendala (`blocked`) | Teknis atau PPIC |
| Project | Terkendala | Kendala terbuka terakhir diselesaikan | Berjalan | PPIC atau super_admin |
| Invoice | (baru) | Buat Invoice dari termin Siap Ditagih (SO harus Berjalan) | Belum Dibayar (`unpaid`); termin Sudah Ditagih (`invoiced`); tahap Selesai terkunci | Finance |
| Invoice | Belum Dibayar | Batalkan Invoice (tanpa pembayaran Pending/Confirmed) | Void; termin kembali Siap Ditagih | Finance |
| Payment | (baru) | Catat Pembayaran (nominal = grand total) | Pending | Finance |
| Payment | Pending | Konfirmasi | Confirmed; invoice Lunas; termin Lunas | Finance |
| Payment | Pending | Tolak | Rejected; invoice, termin, SO tidak berubah | Finance |
| Project | Berjalan | Progress 100% dan semua termin Lunas — `CompleteProjectService` | Selesai; SO Selesai (`closed`, alasan completed) | Sistem |
| Sales Order | Berjalan | Tutup SO manual (tanpa invoice Belum Dibayar) | Selesai/Ditutup; project Dibatalkan | super_admin |

Setiap transisi "Sistem" WAJIB di-assert — ini bagian paling rawan regresi karena tidak ada tombol yang diklik pengguna.

## 2. Spec yang ada

| File | Isi | Status |
| --- | --- | --- |
| `flows/umum/quotation-to-so.spec.ts` | Lihat [quotation-to-sales-order.md](quotation-to-sales-order.md) | Lulus 22 Nov (2x run penuh) |
| `flows/konsultan/alur-project.spec.ts` | Struktur tahap dan bobot 100 (K-05), progress, Ready to Bill (K-11), invoice dan kunci tahap (K-12), pembayaran, penutupan otomatis, kendala (K-17 s/d K-20), override (K-14), void invoice, tutup SO manual | Lulus 22 Nov (2x run penuh) |
| `flows/konsultan/bast.spec.ts`, `flows/konstruksi/bast.spec.ts` | Akses menu per role; buat BAST dari project, cetak PDF, unggah bertanda tangan, terkunci | Lulus di project Teknis (18, 21, dan 22 Nov) |

Spec Konsultan tambahan: `flows/konsultan/alur-positif.spec.ts`, `alur-negatif.spec.ts`, `akses-role.spec.ts` (lulus 22 November 2026; rincian di [`playwright-strategy.md`](playwright-strategy.md) §2.4). Mulai 22 November spec flow dikelompokkan per tipe project: `flows/umum/`, `flows/konsultan/`, `flows/konstruksi/`, dan nanti `flows/support-service/`.

Spec flow dibatasi satu project browser lewat `test.skip(info.project.name !== ...)`; role lain dibuka di dalam test dengan `rolePage(browser, '<role>')` dari `flows/helpers/project-helpers.ts`.

## 3. Celah prioritas

Status 22 November: butir 2, 4, 5, 6, 9, 10 (bagian K-01), dan sebagian 7 (dua threshold sekaligus) sudah dicakup spec Konsultan tambahan dan lulus 22 November.

1. ~~Jalankan `quotation-to-so` dan `konsultan/alur-project` sekali, lalu stabilkan sampai dua kali hijau berturut-turut.~~ Selesai 22 November (2x run penuh hijau).
2. **Role negatif:** Finance/Teknis/PPIC mencoba Kirim, Setujui, atau Tolak Quotation; Marketing dan Teknis membuka URL Invoice/Payment harus 403; Marketing/Finance tidak bisa Buat Project, Catat Kendala, atau Sunting Struktur.
3. **BAST:** B-01 (project Dibatalkan), B-02 (tahap milik project lain), B-05 (periode terbalik), hapus Draft, BAST terkunci tidak bisa Ubah/Hapus/Unggah ulang, banyak BAST per project (B-09), B-10 (status project/SO/termin tidak berubah). Lihat [`../task/bast/README.md`](../../task/bast/README.md) §10. — **Dicakup 22 November** di `flows/konsultan/bast-negatif.spec.ts` (B-01, B-02, B-05, hapus Draft, terkunci, B-09, B-10). B-03 dan B-04 tidak diuji khusus: klien terkunci di form dan pilihan pihak menyerahkan hanya karyawan aktif, sehingga input salah tidak bisa dibuat dari UI.
4. **BR-01 saat Kirim:** total termin bukan 100% atau tanpa item → tombol Kirim hilang dan pesan muncul.
5. **BR-11 penuh:** tombol item/termin hilang saat Dikirim dan `goto(edit)` menghasilkan 403.
6. **Payment:** Tolak Pembayaran (invoice/termin/SO tidak berubah), Pending tidak mengurangi tagihan.
7. **K-11:** progress tepat di threshold; progress melompati dua threshold sekaligus; email Finance (log mailer).
8. **K-06/K-12:** dua invoice aktif lalu batalkan salah satu, kunci tahap tetap.
9. **K-18:** dalam keadaan Terkendala, override super_admin ditolak dan invoice tetap bisa dibuat.
10. **Idempoten:** klik ganda Setujui tidak membuat SO kedua; satu SO satu project (K-01).
11. **K-16:** email pembuatan project ke PPIC dan Teknis.
12. Smoke role Admin dan PPIC; akses read-only Marketing/Finance di halaman Project dan BAST.

Gap yang diterima: **BR-02** (nilai termin dikunci) tidak terjangkau dari browser karena quotation Disetujui read-only. K-15 adalah aturan proses, bukan perilaku aplikasi.

## 4. Hal yang HARUS diverifikasi di tiap flow test (bukan cuma status akhir)

- **Role yang salah tidak bisa trigger action** — misal Marketing tidak boleh buat Invoice, Finance tidak boleh approve Quotation.
- **Guard status** — tombol action custom (Kirim, Setujui, Buat Invoice, dst.) hilang kalau status entitas tidak sesuai syarat (lihat `resource-testing-strategy.md` §3.1).
- **Transaksi atomik** — error di tengah service tidak meninggalkan data parsial atau UI di kondisi aneh.
- **Notifikasi email** — `TermReadyToBillNotification` dan `ProjectCreatedNotification` dikirim sinkron (shared hosting tanpa queue). Bila di-assert, cek lewat log mailer di environment test, bukan UI.
