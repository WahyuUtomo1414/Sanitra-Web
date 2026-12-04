<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Filament\Pages\ImportMasterData;
use App\Models\MsClient;
use App\Models\MsEmployee;
use App\Models\MsItem;
use App\Models\MsProjectType;
use App\Models\MsProjectWorkflow;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Admin: jumlah master data aktif, dengan tautan ke Import Master Data.
 */
class AdminStatsWidget extends StatsOverviewWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Master Data';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Admin->value) ?? false;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Klien Aktif', MsClient::where('active', true)->count())->color('info'),
            Stat::make('Karyawan Aktif', MsEmployee::where('active', true)->count())->color('info'),
            Stat::make('Item Aktif', MsItem::where('active', true)->count())->color('info'),
            Stat::make('Tipe Project Aktif', MsProjectType::where('active', true)->count())
                ->description(MsProjectWorkflow::where('active', true)->count().' tahap workflow aktif')
                ->color('info'),
            Stat::make('Import Master Data', 'Buka')
                ->description('Unggah data master dari Excel')
                ->url(ImportMasterData::getUrl())
                ->color('primary'),
        ];
    }
}
