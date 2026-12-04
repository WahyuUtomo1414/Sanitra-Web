<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Models\TransSalesQuotationHd;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/**
 * Jumlah quotation per bulan (12 bulan terakhir) berdasarkan tanggal quotation, untuk Owner.
 */
class MonthlyQuotationsChart extends ChartWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Quotation per Bulan — 12 Bulan Terakhir';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::SuperAdmin->value) ?? false;
    }

    protected function getData(): array
    {
        $months = collect(range(11, 0))->map(fn (int $monthsAgo): Carbon => now()->startOfMonth()->subMonths($monthsAgo));
        $counts = TransSalesQuotationHd::query()
            ->where('transaction_date', '>=', $months->first()->toDateString())
            ->get(['transaction_date'])
            ->countBy(fn (TransSalesQuotationHd $quotation): string => $quotation->transaction_date->format('Y-m'));

        return [
            'datasets' => [
                [
                    'label' => 'Quotation',
                    'data' => $months->map(fn (Carbon $month): int => (int) ($counts[$month->format('Y-m')] ?? 0))->all(),
                    'backgroundColor' => '#16a34a',
                ],
            ],
            'labels' => $months->map(fn (Carbon $month): string => $month->translatedFormat('M Y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
