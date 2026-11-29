# 04 — Pelaksanaan, Progres, dan Kurva S

Paket paling sensitif karena menyentuh service yang dipakai Konsultan. Prinsip: **jalur Konsultan tidak diubah**, Konstruksi lewat cabang eksplisit.

## 4.1 Tab tahap Konstruksi dipisah

`StagesRelationManager` sekarang dipakai bersama dengan banyak `->visible(fn () => $this->isConstruction())`. Untuk mengisolasi Konsultan:

- Buat `ConstructionStagesRelationManager` (tabel bertingkat, aksi Centang/Batal Centang yang sudah ada dipindah ke sini).
- Daftarkan keduanya di `TransProjectHdResource::getRelations()`; `canViewForRecord()`: `StagesRelationManager` hanya bila bukan Konstruksi, `ConstructionStagesRelationManager` hanya bila Konstruksi.
- Setelah pemisahan, cabang `isConstruction()` di `StagesRelationManager` boleh dibersihkan **hanya** bila dipastikan tidak mengubah perilaku Konsultan; bila ragu, biarkan.

Tabel Konstruksi, urut dari kiri: No (`1`, `1.1`), Nama + poin pekerjaan, Bobot (efektif untuk sub), Rencana (mulai–selesai), Status, Tanggal selesai (`checked_at`), **Tagihan** (nomor invoice + Belum dibayar/Lunas), lalu kolom **Selesai** (checkbox) di paling kanan. Tahap berinduk menampilkan "2 dari 3 selesai".

## 4.2 Centang

![Mockup tab tahap Konstruksi dengan checkbox](mockup/04-pelaksanaan-centang.png)

**Kontrol: checkbox di kolom paling kanan** (keputusan 29 November 2026), menggantikan tombol aksi "Centang" / "Batal Centang" yang sekarang ada di kolom aksi. Kolom ini menempel (sticky) di kanan saat tabel digulir ke samping, jadi nama dan rincian dibaca dulu dari kiri lalu ditandai di kanan. Bukan radio button: radio untuk memilih satu dari beberapa pilihan, sedangkan setiap baris berdiri sendiri (selesai atau belum).

| Baris | Tampilan checkbox | Bisa diklik |
| --- | --- | --- |
| Daun belum selesai | Kotak kosong | Ya → modal **Tandai selesai** (tanggal selesai bawaan hari ini, tidak boleh di masa depan; catatan opsional; info dampak ke tahap induk dan progres) |
| Daun sudah selesai | Kotak hijau ✓ | Ya → modal **Batal centang** (alasan wajib, seperti sekarang) |
| Tahap induk, semua anak selesai | Kotak hijau ✓ | Tidak (otomatis) |
| Tahap induk, sebagian anak selesai | Kotak hijau — | Tidak (otomatis) |
| Sudah masuk invoice (Belum dibayar / Lunas) | Kotak ✓ pudar + 🔒 | Klik → **alert** penjelasan, tidak menyimpan apa pun |
| Project Terkendala | Kotak abu-abu | Klik → **alert** berisi kendala terbuka + tombol ke tab Kendala |

Klik checkbox tidak langsung menyimpan; selalu lewat modal agar tanggal selesai (dasar realisasi Kurva S) tercatat benar.

### Alert validasi

Semua penolakan tampil sebagai **alert modal** (judul, penjelasan, tombol), bukan hanya notifikasi kecil di pojok. Isi pesan juga dilempar ulang oleh service (validasi tidak hanya di UI).

![Mockup alert validasi checkbox](mockup/04-alert-centang.png)

| Kondisi | Alert |
| --- | --- |
| Daun sudah masuk invoice **Lunas** | "Sudah ditagih dan lunas" — status selesai tidak bisa dibatalkan |
| Daun sudah masuk invoice **Belum dibayar** | "Sudah ditagih, belum dibayar" — Finance harus void invoice dulu; tombol Lihat invoice |
| Project Terkendala | "Project sedang terkendala" — sebut kendala terbuka; tombol Buka tab Kendala |
| Klik checkbox tahap induk | Info "Tahap dihitung otomatis" — centang sub-pekerjaannya |
| Tanggal selesai di masa depan / sebelum tanggal mulai project | "Tanggal selesai tidak valid" di modal Tandai selesai |
| Batal centang | Konfirmasi "Batalkan status selesai?" dengan dampak ke tahap induk dan progres, alasan wajib |

### Kunci karena invoice

Aturan yang sudah berjalan, dipertahankan dan sekarang dijelaskan di UI:

- Saat invoice dibuat, semua baris yang sudah Selesai dikunci (`editable = false`, `CreateInvoiceFromTermsService`).
- Invoice **Belum dibayar** yang di-void membuka kunci lagi bila tidak ada invoice aktif lain (`VoidInvoiceService`).
- Invoice **Lunas** tidak bisa di-void, sehingga barisnya terkunci permanen.
- Kolom Tagihan mengambil invoice pertama yang mengunci baris itu (invoice aktif project saat baris dikunci) beserta statusnya. Bila perlu relasi pasti baris → invoice, catat id invoice saat mengunci (kolom tambahan, diputuskan saat implementasi).

![Mockup modal Tandai selesai](mockup/04-modal-tandai-selesai.png)

Aturan service:

`CheckConstructionStageService` / `UncheckConstructionStageService`:

- Hanya **daun** yang bisa dicentang; tahap berinduk ditolak ("Centang sub-pekerjaannya.").
- Setelah centang daun: bila semua anak aktif selesai → tahap induk otomatis Selesai dengan `checked_at` = tanggal selesai anak paling akhir; dicatat di `trans_project_monitoring`.
- Batal centang daun: induk yang Selesai kembali belum selesai (`checked_at` dikosongkan).
- Aturan lama tetap: project Terkendala membekukan centang, tahap terkunci (sudah ditagih) tidak bisa diubah.

## 4.3 Progres project

`RecalculateProjectProgressService`:

```
Support Service → tidak berubah
Konsultan       → tidak berubah (sum progress_weight tahap Selesai)
Konstruksi      → floor( Σ effectiveWeight daun yang Selesai )
```

Untuk project Konstruksi lama yang datar (semua tahap daun, tanpa anak), hasilnya sama persis dengan rumus lama.

## 4.4 Kurva S

`BuildProjectSCurveService`:

- Rencana: daun planning final dengan bobot efektif (float) dan tanggalnya.
- Realisasi: daun pelaksanaan yang dicentang dengan bobot efektif dan `checked_at`.
- `SCurveCalculator` menerima bobot float (sekarang `int`); sesuaikan tipe di PHPDoc dan perhitungan bcmath.
- PDF Kurva S (`ProjectSCurvePdfDataService`): rincian tahap menampilkan tahap dan sub-pekerjaan.

## 4.5 Yang ikut diperiksa

| Fitur | Perlakuan |
| --- | --- |
| Kendala (`trans_project_issue.project_dt_id`) | Pilihan tahap menampilkan daun dengan label `1.1 Personel`. |
| BAST (`trans_bast.project_dt_id`) | Pilihan tahap level 1 saja (BAST per tahap besar, mis. BAST I). |
| Kunci tahap saat invoice (`editable`) | Tidak berubah; mengunci semua baris project. |
| Termin siap tagih | Tidak berubah; membaca `progress_percentage`. |
| Override tahap terkunci, monitoring log | Tetap; log mencatat daun yang diubah. |

## Hasil (29 November 2026)

- `ConstructionStagesRelationManager` baru untuk project Konstruksi **yang punya planning**. `StagesRelationManager` hanya berubah di `canViewForRecord`; Konsultan dan Konstruksi lama tanpa planning tetap memakainya.
- Checkbox = kolom `ViewColumn` dengan satu aksi `toggleDone` yang memilih modal sesuai keadaan baris: Tandai selesai, Batalkan status selesai, atau alert (lunas, belum dibayar + tombol Lihat invoice, project terkendala + tombol Buka tab Kendala, project tidak berjalan, tahap induk otomatis). Kolom menempel di kanan (CSS `sanitra-sticky-end` di `admin-theme`). Kolom aksi Lihat/Override tetap paling kanan setelahnya karena aturan tabel Filament.
- Kolom Tagihan: invoice aktif pertama yang dibuat pada/setelah tanggal selesai baris (tanpa kolom tambahan).
- `StageTree::assertCheckableLeaf()` dan `syncParentCompletion()` dipakai `CheckConstructionStageService`, `UncheckConstructionStageService`, dan cabang Konstruksi `OverrideLockedStageService`. Centang juga menolak tanggal sebelum tanggal mulai project. Perubahan status induk dicatat di monitoring.
- `RecalculateProjectProgressService`: cabang Konstruksi = `floor(round(Σ bobot efektif daun selesai, 6))`; Konsultan dan Support Service tidak berubah.
- Kurva S: rencana dan realisasi memakai bobot efektif daun (float); rincian tahap menampilkan nomor `1.1` dan bobot efektif.
- Kendala: pilihan tahap Konstruksi = daun dengan label `1.1 Personel`. BAST: hanya tahap level 1.
- Diuji di tinker (transaksi di-rollback): tolak centang induk, tolak tanggal sebelum mulai project, progres 1 → 3 → 5 (induk otomatis Selesai dengan tanggal sub terakhir), batal sub mengembalikan induk, semua daun → 100 dan project Selesai, Kurva S terbentuk. Di browser: tab tahap PRO/26/11/0004, alert baris lunas, modal Tandai selesai (dibatalkan), halaman Kurva S.

## Selesai bila

- Project Konstruksi dengan planning bertingkat: centang sub-pekerjaan menaikkan progres sebesar bobot efektif; tahap otomatis selesai saat semua anak selesai.
- Kurva S rencana dan realisasi memakai daun.
- **Regresi Konsultan:** uji manual alur Konsultan (buat project dari SO, ubah status tahap, progres, termin siap tagih, invoice) memberi hasil yang sama dengan sebelum paket ini. Bila pemilik project mengizinkan, jalankan E2E Konsultan (`flows/konsultan`, `resources/trans-project-hd.spec.ts` bagian Konsultan, `quotation-to-so`).
