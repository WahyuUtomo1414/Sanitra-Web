# 02 — Aturan Masuk Panel dan Scope Data

Pagar keamanan portal: siapa boleh masuk panel mana, dan satu scope yang membatasi data klien. Dikerjakan sebelum halaman apa pun agar tidak ada halaman yang lahir tanpa pagar. Acuan: README §3.2, §4 (paragraf pertama), P1, P3, P6, P7.

## Tujuan

- Akun portal tidak pernah bisa masuk `/dashboard`; akun internal (termasuk Super Admin) tidak bisa masuk `/portal`.
- Semua data portal lewat satu scope: project milik `user.client_id`, kategori Konsultan/Konstruksi.

## File yang disentuh

| File | Perubahan |
| --- | --- |
| `app/Models/User.php` | `canAccessPanel()` per panel |
| `app/Services/Client/ClientPortalProjectScope.php` (baru) | Scope query project portal |
| Tempat yang membaca `employee` dari user login | Audit, lihat §3 |

## 1. `canAccessPanel`

```php
public function canAccessPanel(Panel $panel): bool
{
    return match ($panel->getId()) {
        'client' => $this->canAccessClientPortal(),
        default => $this->client_id === null && $this->canAccessInternalPanel(),
    };
}
```

| Panel | Boleh masuk bila |
| --- | --- |
| `dashboard` | `client_id` kosong **dan** aturan sekarang (Super Admin, atau karyawan aktif). Pengecualian Super Admin tetap hanya untuk panel ini. |
| `client` | `client_id` terisi, `active` = true, role `Client`, dan klien masih aktif di master (`ms_client` tidak terhapus/nonaktif). Super Admin **tidak** otomatis boleh. |

Filament memanggil `canAccessPanel` di middleware `Authenticate` pada setiap request, jadi akun yang dinonaktifkan langsung ditolak walau sesinya masih terbuka (README §6 butir 5). Pastikan panel `client` memakai middleware yang sama (task 03).

Perbarui PHPDoc di atas method: alasan L5 tetap berlaku untuk panel `dashboard`.

## 2. Scope data

`ClientPortalProjectScope::apply(Builder $query, User $user, ?string $projectRelation = null): Builder`, polanya meniru `App\Services\Project\ProjectCompanyScope`:

- `client_id = $user->client_id`.
- Tipe project berkategori `ProjectCategory` Konsultan atau Konstruksi (P3). Support Service tidak pernah lolos.
- Semua status project ikut, termasuk Selesai (P7). Tulis batasnya sebagai konstanta/komentar agar mudah dipersempit nanti.
- `$projectRelation` untuk query turunan (mis. `project` untuk BAST).
- User tanpa `client_id` mendapat query kosong (`whereRaw('1 = 0')`), bukan semua data.

Helper `findProjectOrFail(User $user, int $id): TransProjectHd` melempar `ModelNotFoundException` (404) untuk project milik klien lain atau kategori lain (README §4).

## 3. Audit pemakaian `employee`

README §3.2: akun portal tidak boleh lewat kode yang membaca `auth()->user()->employee`. Periksa dengan `grep -rnE -- '->employee|employee_id' app`; per 15 Des 2026 antara lain `ProjectCompanyScope`, `DailyReportGuard`, `StartDailyReportService`, `ServiceDailyReportPage`, `OperatorDailyReportsWidget`. Karena akun portal tidak bisa masuk `dashboard`, cukup pastikan:

- Kode itu hanya dipanggil dari panel `dashboard`, job, atau command, bukan dari route/panel lain.
- Observer/listener global (mis. pencatat log aktivitas, `created_by`) tidak gagal bila user login adalah akun portal (portal hanya membaca, tetapi login dan ganti profil tetap menulis).

Catat hasil audit di bagian "Hasil" di bawah.

## Selesai bila

- Akun portal ditolak di `/dashboard` (403/redirect login), akun internal dan Super Admin ditolak di `/portal`.
- Scope dipakai oleh semua query portal di task 05–09 (cek lewat grep saat penutup).
- Audit §3 tercatat.

## Cara uji

- Sementara panel `client` belum ada, cek `canAccessPanel` lewat `tinker` baca saja dengan objek `Panel` tiruan, atau tunda uji panel sampai task 03.
- E2E keamanan di task 10 butir 3–6 menguji ulang aturan ini.

## Hasil

_(diisi saat dikerjakan)_
