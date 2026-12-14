<?php

namespace App\Providers\Filament;

use App\Filament\Client\Pages\Auth\EditProfile;
use App\Filament\Client\Pages\Auth\Login;
use App\Filament\Client\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Portal Client (/portal): panel baca saja untuk klien Konsultan dan Konstruksi, terpisah dari panel internal
 * `dashboard` (P1). Hanya resource, halaman, dan widget di app/Filament/Client yang terdaftar di sini; siapa yang
 * boleh masuk diatur User::canAccessPanel, datanya dibatasi App\Services\Client\ClientPortalProjectScope.
 */
class ClientPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('client')
            ->path('portal')
            ->login(Login::class)
            ->profile(EditProfile::class, isSimple: false)
            ->brandName('Portal Klien Sanitra')
            ->brandLogo(asset('assets/logo-sanitra-group.png'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('assets/favicon.png'))
            ->darkMode(false)
            ->globalSearch(false)
            ->colors([
                'primary' => Color::hex('#166534'),
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'success' => Color::Green,
                'info' => Color::Lime,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.hooks.admin-theme'),
            )
            // Gantt project Konstruksi memakai ganttDraw(...) yang harus terdefinisi sebelum Alpine berjalan.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.hooks.gantt-scripts'),
            )
            ->discoverResources(in: app_path('Filament/Client/Resources'), for: 'App\Filament\Client\Resources')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
