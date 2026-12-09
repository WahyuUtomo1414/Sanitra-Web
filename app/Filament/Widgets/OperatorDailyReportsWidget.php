<?php

namespace App\Filament\Widgets;

use App\Enums\RoleName;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Filament\Pages\ServiceDailyReportPage;
use App\Models\MsEmployee;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use App\Services\ServiceContract\DailyReportGuard;
use DomainException;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dashboard Operator: status LKH hari ini per kontrak yang ditugaskan, dan LKH ditolak yang perlu diperbaiki.
 */
class OperatorDailyReportsWidget extends Widget
{
    /** Dimuat langsung bersama halaman, bukan menunggu di-scroll (bawaan widget Filament: lazy). */
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.operator-daily-reports-widget';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(RoleName::Operator->value) ?? false;
    }

    /**
     * @return array{today: list<array<string, ?string>>, rejected: list<array<string, ?string>>}
     */
    protected function getViewData(): array
    {
        $employee = auth()->user()?->employee;

        if ($employee === null) {
            return ['today' => [], 'rejected' => []];
        }

        return [
            'today' => TransServiceContract::query()->assignedTo($employee)
                ->with(['status', 'project.client', 'project.status'])
                ->get()
                ->map(fn (TransServiceContract $contract): array => $this->todayItem($contract, $employee))
                ->all(),
            'rejected' => $this->rejectedItems($employee),
        ];
    }

    /**
     * @return array{location: ?string, client: ?string, label: string, color: string, action: ?string, url: ?string}
     */
    private function todayItem(TransServiceContract $contract, MsEmployee $employee): array
    {
        $item = fn (string $label, string $color, ?string $action = null, ?string $url = null): array => [
            'location' => $contract->location,
            'client' => $contract->project?->client?->name,
            'label' => $label,
            'color' => $color,
            'action' => $action,
            'url' => $url,
        ];

        $report = $contract->dailyReports()->with('status')->whereDate('report_date', today())->first();

        if ($report !== null) {
            $status = $report->statusEnum() ?? ServiceDailyStatus::Draft;

            // LKH hanya dapat dibuka operator yang mengisinya.
            if ((int) $report->operator_employee_id !== (int) $employee->id) {
                return $item($status->label().' oleh operator lain', $status->color());
            }

            return $item($status->label(), $status->color(), match ($status) {
                ServiceDailyStatus::Draft => 'Lanjutkan',
                ServiceDailyStatus::Rejected => 'Perbaiki',
                default => 'Lihat',
            }, ServiceDailyReportPage::getUrl(['report' => $report->id]));
        }

        try {
            DailyReportGuard::ensureServiceRunning($contract);
        } catch (DomainException $exception) {
            return $item($exception->getMessage(), 'warning');
        }

        $period = $contract->periodOn(today());

        if ($period === null || $period->status?->code !== ServicePeriodStatus::Running->value || $contract->operatorOn($employee, today()) === null) {
            return $item('Belum bertugas hari ini', 'gray');
        }

        if (! $contract->isServiceDay(today())) {
            return $item('Bukan hari layanan', 'gray');
        }

        return $item('Belum diisi', 'danger', 'Isi LKH', ServiceDailyReportPage::getUrl(['contract' => $contract->id]));
    }

    /**
     * LKH Ditolak dari hari sebelumnya tetap boleh diperbaiki selama periodenya belum ditutup.
     *
     * @return list<array{location: ?string, date: string, url: string}>
     */
    private function rejectedItems(MsEmployee $employee): array
    {
        return TransServiceDailyHd::query()
            ->where('operator_employee_id', $employee->id)
            ->whereDate('report_date', '<', today())
            ->whereRelation('status', 'code', ServiceDailyStatus::Rejected->value)
            ->whereHas('period', fn (Builder $query) => $query->whereRelation('status', 'code', ServicePeriodStatus::Running->value))
            ->with('contract')
            ->orderBy('report_date')
            ->get()
            ->map(fn (TransServiceDailyHd $report): array => [
                'location' => $report->contract?->location,
                'date' => $report->report_date->locale('id')->translatedFormat('l, d F Y'),
                'url' => ServiceDailyReportPage::getUrl(['report' => $report->id]),
            ])
            ->all();
    }
}
