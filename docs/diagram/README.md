# Diagram Aplikasi Web Sanitra

Diagram per 9 Desember 2026 (pertama dibuat 5 Desember), digambar dari kode (migration, model, service, izin role). Semua diagram ditulis dalam Mermaid sehingga tampil langsung di GitHub dan VS Code. Versi cetak (PDF) tidak disimpan di repo; PDF ada di folder Berkas proyek: `Berkas/UML/UML Terbaru <tanggal>/`.

| No | Dokumen | Isi |
| --- | --- | --- |
| 1 | [erd.md](erd.md) | ERD per modul: Master, Penjualan, Project, Konstruksi, Support Service, Keuangan, BAST; daftar status per tipe |
| 2 | [use-case.md](use-case.md) | Use case per role (Super Admin, Admin, Marketing, Finance, Teknis, PPIC, Supervisor, Operator) dan matriks izin |
| 3 | [activity.md](activity.md) | Alur umum Quotation → SO → Project → Invoice → Pembayaran, lalu Konsultan, Konstruksi, Support Service, dan BAST |
| 4 | [state.md](state.md) | Transisi status Quotation, SO, Termin, Project, Tahap, Kendala, Planning, Invoice, Pembayaran, Kontrak, Periode, LKH, BAST |
| 5 | [sequence.md](sequence.md) | Tagih termin sampai Lunas; aktivasi dan tutup periode Support Service |
| – | [selisih.md](selisih.md) | Selisih diagram lama/SRS vs aplikasi (kolom Keputusan untuk pemilik project) dan temuan |

## Membuat ulang PDF

PDF dibuat dari file Markdown di folder ini dengan Playwright (sudah terpasang di repo) dan Mermaid dari CDN, jadi butuh koneksi internet:

```bash
node docs/diagram/build-pdf.mjs
```

Hasilnya `Berkas/UML/UML Terbaru <tanggal>/Sanitra_Diagram_UML_<tanggal>.pdf` (folder Berkas di samping folder repo). Path lain bisa diberikan sebagai argumen: `node docs/diagram/build-pdf.mjs /path/hasil.pdf`. Di PDF, activity diagram dan use case digambar ulang ke gaya UML dokumen lama (swimlane per pelaku dan aktor orang-orangan) oleh `uml-render.mjs`; diagram lain memakai Mermaid apa adanya. Script tidak menyentuh database atau server aplikasi.
