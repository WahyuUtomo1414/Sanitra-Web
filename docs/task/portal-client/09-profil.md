# 09 — Profil

Klien mengganti nama dan password sendiri. Acuan: README §4 (Profil), P8.

## Tujuan

Karena password awal diserahkan langsung oleh Marketing/PPIC (P8), klien harus bisa menggantinya sendiri tanpa email.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Providers/Filament/ClientPanelProvider.php` | `->profile()` dengan halaman portal |
| `app/Filament/Client/Pages/EditProfile.php` (baru, turunan `Filament\Auth\Pages\EditProfile`) | Field nama, password lama, password baru |

## Langkah

1. Pakai halaman profil bawaan Filament, dibatasi ke: nama, password saat ini (wajib untuk ganti password), password baru + konfirmasi.
2. **Email tidak bisa diubah** oleh klien (email adalah username; perubahan lewat Marketing/PPIC dengan reset). Avatar tidak perlu.
3. Jangan memakai `UserProfileResource` milik `dashboard`; halaman itu terkait data karyawan.
4. Setelah ganti password, sesi lain akun itu ikut keluar (`AuthenticateSession` sudah dipasang di task 03).
5. Perubahan nama dan password tercatat di log aktivitas tanpa menyimpan nilai password.

## Selesai bila

- Klien mengganti nama dan password; login ulang dengan password baru berhasil, password lama ditolak.
- Field email tidak bisa diubah.

## Cara uji

- Manual di `/portal/profile` dengan akun portal.
- E2E task 10 (ganti password lalu login ulang).

## Hasil (15 Desember 2026)

- `App\Filament\Client\Pages\Auth\EditProfile` (`->profile(..., isSimple: false)`): nama, email terkunci dengan keterangan, password baru + konfirmasi + password saat ini. Log `portal_profile_updated` tanpa nilai password.
- Diuji: ganti password lewat UI → password baru cocok, password lama ditolak; email tidak berubah.
