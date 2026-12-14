<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'avatar', 'employee_id', 'client_id', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Panel `dashboard`: akun nonaktif ditolak (SRS 3.1): pengguna yang terhubung ke employee nonaktif atau terhapus
     * tidak bisa masuk, dan sesi yang masih terbuka ditolak pada request berikutnya. Pengguna tanpa employee juga
     * ditolak (L5); hanya Super Admin yang tetap bisa masuk tanpa employee agar pemilik tidak terkunci. Akun Portal
     * Client selalu ditolak di sini.
     *
     * Panel `client` (/portal): hanya akun portal aktif dengan role Client milik klien yang masih aktif. Super Admin
     * tidak otomatis boleh (docs/task/portal-client/02-akses-dan-scope.md).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'client' => $this->canAccessClientPortal(),
            default => $this->client_id === null && $this->canAccessInternalPanel(),
        };
    }

    private function canAccessInternalPanel(): bool
    {
        if ($this->hasRole(RoleName::SuperAdmin->value)) {
            return true;
        }

        // Akun tanpa data karyawan tidak boleh masuk (laporan analisa 6 Des, L5); karyawan nonaktif juga ditolak.
        return $this->employee_id !== null && $this->employee()->where('active', true)->exists();
    }

    private function canAccessClientPortal(): bool
    {
        return $this->client_id !== null
            && $this->employee_id === null
            && $this->active
            && $this->hasRole(RoleName::Client->value)
            && $this->client()->where('active', true)->exists();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar
            ? Storage::disk('public')->url($this->avatar)
            : asset('assets/default-user-avatar.svg');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'employee_id');
    }

    /** Klien pemilik akun Portal Client; kosong untuk akun internal. */
    public function client(): BelongsTo
    {
        return $this->belongsTo(MsClient::class, 'client_id');
    }

    public function isPortalUser(): bool
    {
        return $this->client_id !== null;
    }
}
