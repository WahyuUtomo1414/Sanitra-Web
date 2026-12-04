<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectCategory;
use App\Enums\RoleName;
use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\PaymentStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\TermStatus;
use App\Models\TransProjectHd;
use App\Models\TransSalesInvoiceHd;
use App\Models\TransSalesOrderHd;
use App\Models\TransSalesPayment;
use App\Models\TransSalesQuotationHd;
use App\Models\TransSalesTerm;
use App\Services\Project\BuildProjectSCurveService;
use App\Services\Project\SCurve\SCurveResult;
use App\Support\Formatting\IndonesianMoneyFormatter;
use DomainException;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Ringkasan bisnis untuk Owner (super_admin). Semua angka dari data transaksi.
 */
class OwnerStats extends StatsOverviewWidget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Ringkasan Owner';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::SuperAdmin->value) ?? false;
    }

    protected function getStats(): array
    {
        $quotationsThisMonth = TransSalesQuotationHd::query()
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
        $openOrderValue = (float) TransSalesOrderHd::whereRelation('status', 'code', OrderStatus::Open->value)->sum('grand_total');
        $unpaidInvoices = TransSalesInvoiceHd::whereRelation('status', 'code', InvoiceStatus::Unpaid->value);
        $unpaidCount = (clone $unpaidInvoices)->count();
        $unpaidTotal = (float) (clone $unpaidInvoices)->sum('grand_total');
        $readyToBill = TransSalesTerm::whereRelation('status', 'code', TermStatus::ReadyToBill->value)->count();
        $revenueThisMonth = (float) TransSalesPayment::whereRelation('status', 'code', PaymentStatus::Confirmed->value)
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
        $activeProjects = TransProjectHd::whereHas('status', fn ($query) => $query
            ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))->count();
        $blockedProjects = TransProjectHd::whereRelation('status', 'code', ProjectStatus::Blocked->value)->count();
        $lateProjects = $this->lateConstructionProjects();

        return [
            Stat::make('Quotation Bulan Ini', $quotationsThisMonth)
                ->color('info'),
            Stat::make('Nilai SO Berjalan', IndonesianMoneyFormatter::formatRupiah($openOrderValue))
                ->color('primary'),
            Stat::make('Invoice Belum Dibayar', $unpaidCount)
                ->description(IndonesianMoneyFormatter::formatRupiah($unpaidTotal))
                ->color($unpaidCount > 0 ? 'warning' : 'success'),
            Stat::make('Revenue Bulan Ini', IndonesianMoneyFormatter::formatRupiah($revenueThisMonth))
                ->color('success'),
            Stat::make('Termin Siap Tagih', $readyToBill)
                ->color($readyToBill > 0 ? 'info' : 'gray'),
            Stat::make('Project Aktif', $activeProjects)
                ->color('info'),
            Stat::make('Project Terkendala', $blockedProjects)
                ->color($blockedProjects > 0 ? 'warning' : 'success'),
            Stat::make('Project Konstruksi Terlambat', $lateProjects)
                ->description('Deviasi Kurva S < '.number_format(SCurveResult::LATE_THRESHOLD, 0).'%')
                ->color($lateProjects > 0 ? 'danger' : 'success'),
        ];
    }

    /**
     * Project Konstruksi aktif dengan planning final yang deviasi Kurva S minggu berjalannya
     * di bawah ambang terlambat.
     */
    private function lateConstructionProjects(): int
    {
        $service = app(BuildProjectSCurveService::class);

        return TransProjectHd::query()
            ->whereHas('status', fn ($query) => $query
                ->whereIn('code', [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value]))
            ->whereRelation('projectType', 'category', ProjectCategory::Konstruksi->value)
            ->with(['projectType', 'status'])
            ->get()
            ->filter(function (TransProjectHd $project) use ($service): bool {
                if (! $project->hasFinalPlanning()) {
                    return false;
                }

                try {
                    return $service->execute($project)->deviation() < SCurveResult::LATE_THRESHOLD;
                } catch (DomainException) {
                    return false;
                }
            })
            ->count();
    }
}
