<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\QuotationStatus;
use App\Models\TransSalesQuotationHd;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class MarketingConversionChartWidget extends ChartWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected ?string $heading = 'Konversi Quotation — 6 Bulan Terakhir';

    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Marketing->value) ?? false;
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i): Carbon => now()->startOfMonth()->subMonths($i));
        // Satu query untuk 6 bulan dan dua status, lalu dihitung per bulan di PHP.
        $counts = TransSalesQuotationHd::query()
            ->with('status:id,code')
            ->whereHas('status', fn ($query) => $query->whereIn('code', [QuotationStatus::Sent->value, QuotationStatus::Approved->value]))
            ->where('transaction_date', '>=', $months->first()->toDateString())
            ->get(['id', 'status_id', 'transaction_date'])
            ->countBy(fn (TransSalesQuotationHd $quotation): string => $quotation->status->code.'|'.Carbon::parse($quotation->transaction_date)->format('Y-m'));
        $countFor = fn (QuotationStatus $status, Carbon $month): int => (int) ($counts[$status->value.'|'.$month->format('Y-m')] ?? 0);

        return [
            'labels' => $months->map(fn (Carbon $m): string => $m->translatedFormat('M Y'))->toArray(),
            'datasets' => [
                [
                    'label' => 'Dikirim',
                    'data' => $months->map(fn (Carbon $m): int => $countFor(QuotationStatus::Sent, $m))->toArray(),
                    'backgroundColor' => 'rgba(251, 191, 36, 0.8)',
                ],
                [
                    'label' => 'Disetujui',
                    'data' => $months->map(fn (Carbon $m): int => $countFor(QuotationStatus::Approved, $m))->toArray(),
                    'backgroundColor' => 'rgba(34, 197, 94, 0.8)',
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
