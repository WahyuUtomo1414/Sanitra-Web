<?php

namespace App\Filament\Client\Pages;

use App\Filament\Client\Widgets\ClientProjectCards;
use App\Filament\Client\Widgets\ClientWelcomeWidget;
use Filament\Pages\Dashboard as BaseDashboard;

/** Beranda Portal Client: kartu per project (docs/task/portal-client/05-beranda-daftar-project.md). */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Beranda';

    public static function getNavigationLabel(): string
    {
        return 'Beranda';
    }

    public function getWidgets(): array
    {
        return [ClientWelcomeWidget::class, ClientProjectCards::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
