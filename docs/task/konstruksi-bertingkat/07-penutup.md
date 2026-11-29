# 07 — Penutup

## 7.1 Dokumentasi

- `docs/database.md`: kolom `parent_id` di tiga tabel, aturan urutan datar, bobot efektif.
- `docs/filament-resource.md`: tab Tahap Pekerjaan bertingkat, `ConstructionStagesRelationManager`, Planning bertingkat, Gantt.
- `docs/bisnis-type/konstruksi.md`: sub-pekerjaan, aturan bobot dan centang (K3–K6).
- `docs/handover.md`: status dan pekerjaan terbuka.
- Regenerasi ERD: `Berkas/ERD/sumber/build.py` (tambah penjelasan `parent_id` di `desc.py`), lalu cetak ulang PDF.

## 7.2 Uji regresi Konsultan (wajib)

Uji manual di browser dengan akun per role, dibandingkan dengan perilaku sebelum paket ini:

1. Quotation Konsultan → SO → project: 10 tahap datar tersalin, poin teks tetap ada.
2. Ubah status tahap (Sedang Dikerjakan, Selesai, Terkendala) → progres naik sesuai bobot.
3. Termin siap tagih sesuai ambang → invoice → pembayaran.
4. Tab Tahap Pekerjaan tipe Konsultan: tambah, ubah, seret, hapus.

## 7.3 E2E (menunggu izin pemilik project)

- Jalankan dulu spec Konsultan sebagai bukti regresi.
- Tulis ulang spec yang basi: `ms-project-workflow.spec.ts` (sekarang tab Tahap Pekerjaan), `flows/konstruksi/planning.spec.ts`, `kurva-s.spec.ts`, `flows/helpers/planning-helpers.ts`; tambah skenario sub-pekerjaan (tambah, centang anak, induk otomatis selesai, progres bobot efektif).
- Preflight sesuai `docs/testing-safety.md`.

## Hasil (29 November 2026)

- 7.1: `docs/database.md`, `docs/filament-resource.md`, `docs/bisnis-type/konstruksi.md`, `docs/handover.md` diperbarui. Penjelasan kolom baru ditambahkan di `Berkas/ERD/sumber/desc.py`; PDF ERD dicetak ulang setelah pemilik project menjalankan migrate kolom revisi.
- 7.2: menunggu uji manual pemilik project.
- 7.3: ditunda atas permintaan pemilik project (fokus kecepatan pengembangan).
