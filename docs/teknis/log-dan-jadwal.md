# Log dan Jadwal

> **Dicek ke kode:** 16 Desember 2026, commit `739e91e`. Bila isi dokumen berbeda dengan kode, kode yang berlaku; laporkan selisihnya.

## 1. Tiga jenis log

| Log | Isi | Tempat melihat | Disimpan |
| --- | --- | --- | --- |
| Activity Log | Siapa mengubah data apa | Menu Sistem | 365 hari |
| Log Error | Error aplikasi: pesan, URL, pengguna, 10 baris trace | Menu Sistem, tabel `sys_error_log` | 60 hari |
| Log Laravel | Error lengkap dan peringatan | `storage/logs/laravel.log`, atau `laravel-YYYY-MM-DD.log` bila `LOG_STACK=daily` | Dengan `LOG_STACK=daily` dan `LOG_DAILY_DAYS=14` dihapus otomatis setelah 14 hari; dengan `single` (bawaan) tidak pernah dihapus |

Riwayat project (perubahan tahap, override, dan kendala) punya tabel sendiri, `trans_project_monitoring`.

Log Error diisi dari `bootstrap/app.php` memakai model `ErrorLog`. Error validasi, login, izin, dan halaman tidak ditemukan tidak dicatat di sana.

## 2. Jadwal

| Waktu | Perintah | Akibat bila tidak jalan |
| --- | --- | --- |
| 00:00 tiap hari | `filament-excel:prune` | File Unduh Excel menumpuk |
| 00:10 tiap hari | `service:activate-periods` | Periode Support Service tidak aktif, terminnya tidak Siap Ditagih, dan LKH bulan baru tidak bisa diisi |
| 07:00 tiap hari | `service:renewal-reminders` | Marketing tidak menerima pengingat perpanjangan |
| 07:00 tiap hari | `invoice:due-reminders` | Finance tidak menerima ringkasan jatuh tempo |
| 00:00 tiap Minggu | `error-log:prune --days=60` | Log Error terus membesar |
| 00:00 tiap Minggu | `activitylog:clean --force` | Activity Log terus membesar. Tanpa `--force` perintah ini meminta konfirmasi di production dan gagal (terjadi di staging sampai 16 Desember 2026) |

Jadwal aplikasi ada di `routes/console.php`; `filament-excel:prune` didaftarkan paketnya. Periksa dengan `php artisan schedule:list`.

Tiga perintah harian `service:*` dan `invoice:*` menerima `--date=YYYY-MM-DD` untuk memakai tanggal lain. **Ini bukan mode coba-coba:** email tetap terkirim dan periode tetap diaktifkan.

Cara memasang cron ada di [deployment.md](../panduan/deployment.md).

## 3. Menelusuri error

1. Buka Log Error dan cari waktu kejadiannya.
2. Cocokkan pesannya dengan `storage/logs/laravel.log` untuk trace lengkap.
3. Bila datanya berubah tidak semestinya, cari pelakunya di Activity Log.
