# 03 — Panel `client` di `/portal`

Kerangka panel: login, tampilan, navigasi. Halamannya masih kosong (diisi task 05–09). Acuan: README §1, P1, P2, Q3.

## Tujuan

Panel Filament kedua yang terpisah total dari `dashboard`: resource, widget, dan menu internal tidak terdaftar di sini.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Providers/Filament/ClientPanelProvider.php` (baru) | Panel `client`, path `portal` |
| `bootstrap/providers.php` | Daftarkan provider |
| `app/Filament/Client/` (baru) | Folder `Pages/`, `Resources/`, `Widgets/` khusus portal |
| `resources/views/filament/client/` (baru) | View khusus portal |
| `docs/teknis/filament.md`, `docs/teknis/arsitektur.md` | Panel kedua |

## Langkah

1. Buat dengan `php artisan make:filament-panel client --no-interaction`, lalu sesuaikan:
   - `->id('client')->path('portal')->login()`, tanpa `->registration()` dan tanpa reset password lewat email (P8).
   - `discoverResources/Pages/Widgets` hanya dari `app/Filament/Client/...`. **Jangan** memakai folder `app/Filament/Resources` milik `dashboard`.
   - Middleware dan `authMiddleware` sama dengan `DashboardPanelProvider` (`Authenticate`, `AuthenticateSession`, dll.) agar `canAccessPanel` dicek setiap request.
   - Tanpa plugin Shield; akses diatur `canAccessPanel` dan scope task 02.
   - Warna dan logo sama dengan `dashboard`, judul "Portal Klien Sanitra".
   - `->spa()` hanya bila `dashboard` juga memakainya.
2. Bahasa Indonesia saja (Q3): ikuti locale yang dipakai `dashboard`.
3. Tampilan HP: `->sidebarCollapsibleOnDesktop()` atau navigasi atas (`->topNavigation()`), cukup 3 menu: Beranda, Project, Profil.
4. Pastikan render hook dan asset global milik `dashboard` (mis. `filament/hooks/gantt-scripts.blade.php`) didaftarkan ulang di panel ini bila dibutuhkan task 07, bukan di-share lewat `AppServiceProvider` tanpa sengaja.
5. Halaman login: setelah login sukses akun internal yang tidak lolos `canAccessPanel` mendapat pesan Filament standar; tidak perlu halaman khusus.

## Selesai bila

- `/portal/login` tampil; akun portal (dibuat manual lewat tinker oleh pemilik project, atau setelah task 04) bisa login dan melihat halaman kosong berjudul portal.
- Tidak ada menu, resource, atau widget internal di `/portal` (cek `php artisan route:list --path=portal`: hanya route panel `client`).
- `/dashboard` tidak berubah.

## Cara uji

- `php artisan route:list --path=portal`.
- Buka `/portal` di browser lebar dan 375×812.
- Coba login akun internal di `/portal` dan akun portal di `/dashboard`: keduanya ditolak (task 02).

## Hasil (15 Desember 2026)

- `app/Providers/Filament/ClientPanelProvider.php` (id `client`, path `portal`), didaftarkan di `bootstrap/providers.php`. Login `App\Filament\Client\Pages\Auth\Login` memakai layout login internal; catatan kaki berganti "Portal Klien … Lupa password? Hubungi Marketing atau PPIC Sanitra." bila panel `client`.
- Navigasi sidebar (Beranda, Project, menu Profil di avatar). `topNavigation()` sempat dicoba tetapi logo menimpa menu, jadi kembali ke sidebar yang di HP otomatis jadi menu geser.
- Tanpa Shield, tanpa registrasi, tanpa reset password email (P8). Render hook tema dan script Gantt ikut dipasang.
- Diuji di server SQLite sementara: `route:list --path=portal` hanya 6 route portal; login akun portal berhasil.
