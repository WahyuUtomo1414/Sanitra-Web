<?php

namespace App\Filament\Widgets;

use App\Enums\Status\ProjectStatus;
use App\Models\MsClient;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use App\Models\MsItem;
use App\Models\TransProjectHd;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OwnerStats extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    protected ?string $heading = 'Ringkasan Owner';

    protected function getStats(): array
    {
        return [
            Stat::make('Total Perusahaan', MsCompany::count()),
            Stat::make('Total Karyawan', MsEmployee::count()),
            Stat::make('Total Klien', MsClient::count()),
            Stat::make('Total Item', MsItem::count()),
            Stat::make('Quotation Bulan Ini', 24)->description('Data contoh — transaksi belum tersedia'),
            Stat::make('Project Aktif', TransProjectHd::whereHas('status', fn ($query) => $query
                ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))->count()),
            Stat::make('Project Terkendala', TransProjectHd::whereRelation('status', 'code', ProjectStatus::Blocked->value)->count()),
            Stat::make('Invoice Outstanding', 8)->description('Data contoh — transaksi belum tersedia'),
            Stat::make('Revenue Bulan Ini', 'Rp 125.000.000')->description('Data contoh — transaksi belum tersedia'),
        ];
    }
}
