# Filament dan Tampilan

> **Dicek ke kode:** 9 Desember 2026, commit `23e2cff`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Ringkasan

Semua halaman ada di satu panel Filament, `dashboard`, yang diatur di `app/Providers/Filament/DashboardPanelProvider.php`. Tampilan berbahasa Indonesia, hanya mode terang, dan tanpa pencarian global.

## 2. Susunan resource

```text
app/Filament/Resources/TransSalesInvoiceHds/
├── TransSalesInvoiceHdResource.php   label, slug, grup menu, izin
├── Pages/                            List, Create, Edit, View
├── Schemas/                          form dan halaman detail
├── Tables/                           kolom, filter, aksi
└── RelationManagers/                 tab data terkait
```

Tidak semua resource punya setiap folder. Contoh saudaranya dicek dulu sebelum membuat yang baru.

Slug berbahasa Inggris, label berbahasa Indonesia. Grup menu: Penjualan, Project, Keuangan, Master Data, Pengguna, Sistem.

## 3. Komponen bersama

Cek daftar ini sebelum membuat komponen baru.

| Komponen | Kegunaan |
| --- | --- |
| `MoneyInput::make()` dan `MoneyInput::display()` | Input Rupiah dan nominal yang hanya dibaca |
| `DatePickerWithPresets` | Tanggal dengan tombol "+N hari" |
| `TransactionDatePicker` | Tanggal yang tidak boleh mendahului dokumen sumber |
| `PointListRepeater` | Daftar poin yang disimpan sebagai JSON |
| `ReferencedMasterAction::guard()` | Tombol hapus master yang masih dipakai |
| `IndonesianMoneyFormatter` | Format Rupiah di tabel, detail, dan PDF |
| `FilamentTableExcelExport` | Tombol Unduh Excel |

## 4. Aturan bawaan

`AppServiceProvider` mengatur ini untuk semua halaman, jadi tidak perlu ditulis ulang:

- Date picker Filament dengan tampilan `27 Nov 2026`.
- `Textarea` maksimal 5.000 karakter.
- Pesan salah tipe atau ukuran file memakai nama format dan MB.
- Konfirmasi hapus menyebut kode dan nama data.
- Ajakan membuat data di tabel kosong hanya muncul bila tombol buatnya tampil.

## 5. Form, tabel, dan modal

- Field yang menentukan field lain diletakkan lebih dulu.
- Form memakai dua kolom; catatan, alamat, dan teks panjang selebar penuh.
- Modal detail memakai `Grid::make(2)`, dengan teks panjang `columnSpanFull()`.
- Nomor dokumen dan hasil hitungan hanya dibaca. Hitungan di form hanya pratinjau; nilai akhirnya dihitung service.
- Tombol aksi hanya muncul pada status yang sesuai. Service tetap memeriksa ulang.
- Format uang, tanggal, dan status sama di tabel, detail, dan PDF.

## 6. Tema

Warna utama `#166534`. CSS tambahan ada di `resources/views/filament/hooks/admin-theme.blade.php` dan dipasang lewat render hook, bukan tema Vite. Dua hook lain: `gantt-scripts` untuk Gantt planning dan `relation-tab-scroll` untuk tab relasi.

**Jangan menambah Vue, React, atau tema Filament berbasis Vite.** Server hosting tidak punya Node.js. Pakai Livewire, Alpine, dan Blade; grafik memakai `ChartWidget`.

## 7. Upload file

| File | Disk | Batas |
| --- | --- | --- |
| Logo perusahaan, gambar item, avatar | `public` | 2 MB |
| Bukti pembayaran | `public` | 5 MB |
| Dokumen klien dan karyawan, lampiran kendala, BAST dan Laporan Pemeliharaan bertanda tangan | `local` | 10 MB |
| Excel import master | `local`, dihapus setelah diproses | 5 MB |

File di disk `local` tidak punya URL tetap. File dibuka lewat tautan sementara.

## 8. Jebakan

- **State awal `MoneyInput` harus angka mentah.** Nilai berpemisah ribuan seperti `12.000.000` bisa terbaca sebagai 12.
- **Kunci error `ValidationException` dari service tidak cocok dengan field di modal**, sehingga pesannya tidak muncul. Pakai `NotifiesServiceErrors`.
- **`DatePickerWithPresets` menyisipkan HTML ke markup Filament.** Cek lagi setelah upgrade Filament.
- **Halaman baru tidak muncul?** Jalankan `php artisan optimize:clear` dan `php artisan filament:clear-cached-components`.
