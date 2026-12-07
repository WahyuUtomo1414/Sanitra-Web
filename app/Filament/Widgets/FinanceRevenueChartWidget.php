<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\PaymentStatus;
use App\Models\TransSalesPayment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class FinanceRevenueChartWidget extends ChartWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected ?string $heading = 'Revenue Masuk — 6 Bulan Terakhir';

    protected static ?int $sort = 4;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Finance->value) ?? false;
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i): Carbon => now()->startOfMonth()->subMonths($i));
        // Satu query untuk 6 bulan, lalu dijumlah per bulan di PHP (sama seperti MonthlyQuotationsChart).
        $revenue = TransSalesPayment::whereRelation('status', 'code', PaymentStatus::Confirmed->value)
            ->where('transaction_date', '>=', $months->first()->toDateString())
            ->get(['transaction_date', 'amount'])
            ->groupBy(fn (TransSalesPayment $payment): string => Carbon::parse($payment->transaction_date)->format('Y-m'))
            ->map(fn ($payments): float => (float) $payments->sum('amount'));

        return [
            'labels' => $months->map(fn (Carbon $m): string => $m->translatedFormat('M Y'))->toArray(),
            'datasets' => [
                [
                    'label' => 'Revenue (Rp)',
                    'data' => $months->map(fn (Carbon $m): float => (float) ($revenue[$m->format('Y-m')] ?? 0))->toArray(),
                    'backgroundColor' => 'rgba(22, 101, 52, 0.8)',
                    'borderColor' => 'rgb(22, 101, 52)',
                    'borderWidth' => 1,
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
