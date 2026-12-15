<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    protected static string $layout = 'filament.layouts.auth';

    /**
     * Panel internal dan Portal Client memakai sesi login yang sama. Kalau yang sedang login tidak boleh masuk
     * panel ini (misalnya akun internal membuka /portal/login), sesinya diakhiri dulu agar form login tampil,
     * bukan dialihkan ke halaman 403 tanpa jalan keluar.
     */
    public function mount(): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof FilamentUser && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();
        }

        parent::mount();
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Selamat Datang';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Silakan masukkan kredensial akun Anda untuk mengakses sistem.';
    }

    public function hasLogo(): bool
    {
        return false;
    }
}
