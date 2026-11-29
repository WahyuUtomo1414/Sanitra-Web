# 04 — Pelaksanaan, Progres, dan Kurva S

Paket paling sensitif karena menyentuh service yang dipakai Konsultan. Prinsip: **jalur Konsultan tidak diubah**, Konstruksi lewat cabang eksplisit.

## 4.1 Tab tahap Konstruksi dipisah

`StagesRelationManager` sekarang dipakai bersama dengan banyak `->visible(fn () => $this->isConstruction())`. Untuk mengisolasi Konsultan:

- Buat `ConstructionStagesRelationManager` (tabel bertingkat, aksi Centang/Batal Centang yang sudah ada dipindah ke sini).
- Daftarkan keduanya di `TransProjectHdResource::getRelations()`; `canViewForRecord()`: `StagesRelationManager` hanya bila bukan Konstruksi, `ConstructionStagesRelationManager` hanya bila Konstruksi.
- Setelah pemisahan, cabang `isConstruction()` di `StagesRelationManager` boleh dibersihkan **hanya** bila dipastikan tidak mengubah perilaku Konsultan; bila ragu, biarkan.

Tabel Konstruksi: No (`1`, `1.1`), Nama, Bobot (efektif untuk sub), Mulai–Selesai, Status, Tanggal selesai (`checked_at`), Detail (poin). Tahap berinduk menampilkan "2 dari 3 selesai".

## 4.2 Centang

![Mockup tab tahap Konstruksi dengan checkbox](mockup/04-pelaksanaan-centang.png)

**Kontrol: checkbox di awal baris** (keputusan 29 November 2026), menggantikan tombol aksi "Centang" / "Batal Centang" yang sekarang ada di kolom aksi. Bukan radio button: radio untuk memilih satu dari beberapa pilihan, sedangkan setiap baris berdiri sendiri (selesai atau belum).

| Baris | Tampilan checkbox | Bisa diklik |
| --- | --- | --- |
| Daun belum selesai | Kotak kosong | Ya → modal **Tandai selesai** (tanggal selesai bawaan hari ini, tidak boleh di masa depan; catatan opsional; info dampak ke tahap induk dan progres) |
| Daun sudah selesai | Kotak hijau ✓ | Ya → modal **Batal centang** (alasan wajib, seperti sekarang) |
| Tahap induk, semua anak selesai | Kotak hijau ✓ | Tidak (otomatis) |
| Tahap induk, sebagian anak selesai | Kotak hijau — | Tidak (otomatis) |
| Project Terkendala atau tahap terkunci (sudah ditagih) | Kotak abu-abu | Tidak; tooltip menjelaskan alasannya |

Klik checkbox tidak langsung menyimpan; selalu lewat modal agar tanggal selesai (dasar realisasi Kurva S) tercatat benar.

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

## Selesai bila

- Project Konstruksi dengan planning bertingkat: centang sub-pekerjaan menaikkan progres sebesar bobot efektif; tahap otomatis selesai saat semua anak selesai.
- Kurva S rencana dan realisasi memakai daun.
- **Regresi Konsultan:** uji manual alur Konsultan (buat project dari SO, ubah status tahap, progres, termin siap tagih, invoice) memberi hasil yang sama dengan sebelum paket ini. Bila pemilik project mengizinkan, jalankan E2E Konsultan (`flows/konsultan`, `resources/trans-project-hd.spec.ts` bagian Konsultan, `quotation-to-so`).
