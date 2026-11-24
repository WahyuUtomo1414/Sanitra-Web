# Task 04 — Filament: Master, Kontrak, Periode, Verifikasi

**Tujuan:** halaman desktop untuk Admin, Teknis, Supervisor, Finance, dan Marketing. Halaman pengisian LKH untuk operator ada di [05-lkh-mobile.md](05-lkh-mobile.md).

**Pola:** resource dibuat dengan `make:filament-resource ... --soft-deletes --view --panel=dashboard`; aksi bisnis memanggil service lewat `runServiceAction()` (`NotifiesServiceErrors`), dijaga `->authorize()` dan `Gate::authorize()` di dalam `action()`.

## 1. Master Daftar Pekerjaan IPAL

- [ ] Resource `MsServiceChecklistHdResource`, menu **Master Data → Daftar Pekerjaan IPAL**, slug `service-checklists`.
- [ ] Form: Bagian (select enum), Nama Grup, Urutan, "Cetak satu baris" (`is_single_row`), Aktif, Catatan; repeater **Pekerjaan** (relationship `details`, `orderColumn('sequence')`, reorderable): Nama Pekerjaan, Catatan, Aktif. Grup `is_single_row` wajib tepat 1 pekerjaan.
- [ ] Tabel: Bagian, Urutan, Grup, Jumlah Pekerjaan, Aktif; urut bawaan Bagian → Urutan; filter Bagian dan Aktif.
- [ ] Infolist: tabel pekerjaan (`RepeatableEntry::table`, pola Template Termin).
- [ ] Catatan di halaman: perubahan master hanya berlaku untuk LKH baru.

## 2. Kontrak Layanan

- [ ] Resource `TransServiceContractResource`, menu **Project → Kontrak Layanan**, slug `service-contracts`.
- [ ] Tombol **Buat Kontrak** juga di halaman project Support Service (bila belum punya kontrak), membuka create dengan `?project=`.
- [ ] Form create (memanggil `CreateServiceContractService`): Project (hanya Support Service tanpa kontrak), Tanggal Kontrak, Lokasi, Jenis Layanan (radio Full/Half), Hari Layanan (checkbox Senin–Minggu, tampil bila Half, tepat 3), Mulai Pelaksanaan (DatePicker, hanya tanggal 1), Akhir Pelaksanaan (akhir bulan; bantuan "minimal 12 bulan"), Supervisor, Operator (repeater: employee, utama, mulai tugas), Catatan.
- [ ] Ringkasan sebelum simpan: jumlah bulan, jumlah termin SO, tanggal pengingat perpanjangan.
- [ ] Infolist: data kontrak, status, client (dari project), progres, tanggal pengingat dan kapan terkirim.
- [ ] Relation manager **Operator** (`ManageContractOperatorsService`): tambah, akhiri tugas, jadikan utama.
- [ ] Relation manager **Periode**: No, Bulan, Status, Status Bayar (badge dari invoice termin: Belum Ditagih / Belum Dibayar / Lunas), LKH terverifikasi / hari layanan (misalnya 20/22), aksi **Cetak Laporan** (task 06), **Tutup Periode** (unggah file, nama dan jabatan pelanggan), **Unduh Laporan Bertanda Tangan**.
- [ ] Banner merah di kontrak dan project saat project Terkendala: "Layanan ditangguhkan: {deskripsi issue}".

## 3. Lembar Kerja Harian (desktop)

- [ ] Resource `TransServiceDailyHdResource`, menu **Project → Lembar Kerja Harian**, slug `service-daily-reports`, tanpa tombol create (pengisian lewat halaman mobile, task 05).
- [ ] Tabel: Tanggal, Kontrak/Lokasi, Operator, Status, Jumlah K/R, Diverifikasi Oleh; filter Kontrak, Periode, Status, Tanggal. Bawaan untuk Supervisor: status Dikirim.
- [ ] View: kepala (lokasi, hari/tanggal, operator), tabel pekerjaan per bagian dan grup seperti Excel (kolom N K R, S B, Keterangan), Lain-lain, Catatan, lampiran (galeri foto).
- [ ] Aksi **Verifikasi** dan **Tolak** (alasan wajib) di view dan sebagai aksi baris.

## 4. Project dan issue

- [ ] `TransProjectHd` view: untuk Support Service, sembunyikan tab Tahap, Planning, Kurva S; tampilkan ringkasan kontrak dan tautan ke kontrak.
- [ ] `IssuesRelationManager`: Finance melihat tombol **Catat Kendala** di project Support Service; tombol **Selesaikan** hanya tampil untuk role pembuat (`raised_by_role`) atau Super Admin; kolom "Dibuat oleh (role)".

## 5. Sales Order dan Quotation

- [ ] Form termin quotation Support Service: field Threshold disembunyikan (otomatis 0); tombol **Pakai Template** menampilkan template Support Service.
- [ ] Tabel termin SO Support Service: kolom Periode (Januari 2027, ...) setelah kontrak dibuat.
