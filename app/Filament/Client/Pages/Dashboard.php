<?php

namespace App\Filament\Client\Pages;

use App\Filament\Client\Widgets\ClientProjectCards;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/** Beranda Portal Client: kartu per project (docs/task/portal-client/05-beranda-daftar-project.md). */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Beranda';

    public static function getNavigationLabel(): string
    {
        return 'Beranda';
    }

    public function getSubheading(): string|Htmlable|null
    {
        $clientName = auth()->user()?->client?->name;

        return $clientName !== null
            ? "Selamat datang, {$clientName}. Pantau progres project Anda bersama Sanitra di sini."
            : 'Pantau progres project Anda bersama Sanitra di sini.';
    }

    public function getWidgets(): array
    {
        return [ClientProjectCards::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
