<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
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

class DashboardPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('dashboard')
            ->path('dashboard')
            ->login(Login::class)
            ->brandName(config('app.name'))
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
            // Sebelum Alpine berjalan, supaya x-data="ganttDraw(...)" sudah terdefinisi saat halaman dimuat.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.hooks.gantt-scripts'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.hooks.relation-tab-scroll'),
            )
            // Transaksi harian di atas, data referensi di bawah (dilipat bawaan).
            ->navigationGroups([
                NavigationGroup::make('Penjualan'),
                NavigationGroup::make('Project'),
                NavigationGroup::make('Keuangan'),
                NavigationGroup::make('Master Data')->collapsed(),
                NavigationGroup::make('Pengguna'),
                NavigationGroup::make('Sistem')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            ->plugins([
                // Bawaan plugin memakai grup "Filament Shield" yang tidak terdaftar di navigationGroups(),
                // sehingga tampil paling atas. Disatukan ke grup Pengguna.
                FilamentShieldPlugin::make()
                    ->navigationGroup('Pengguna')
                    ->navigationLabel('Role & Izin')
                    ->navigationSort(2),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
