<?php

namespace App\Filament\Client\Pages\Auth;

use App\Filament\Pages\Auth\Login as InternalLogin;
use Illuminate\Contracts\Support\Htmlable;

/** Login Portal Client: tampilan sama dengan login internal, teks untuk klien. */
class Login extends InternalLogin
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Portal Klien';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masuk untuk memantau progres project Anda bersama Sanitra.';
    }
}
