<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\ServiceDailyStatus;
use App\Models\MsEmployee;
use App\Models\MsServiceChecklistHd;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use App\Services\Project\ProjectMutation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Membuka LKH satu tanggal. Bila sudah ada, LKH yang ada dikembalikan; bila belum, baris pekerjaan disalin dari master aktif.
 */
class StartDailyReportService
{
    public function execute(TransServiceContract $contract, CarbonInterface|string $date, MsEmployee $operator): TransServiceDailyHd
    {
        $date = CarbonImmutable::parse($date)->startOfDay();

        return DB::transaction(function () use ($contract, $date, $operator): TransServiceDailyHd {
            $contract = TransServiceContract::query()->lockForUpdate()->findOrFail($contract->id);

            $existing = $contract->dailyReports()->whereDate('report_date', $date)->first();
            if ($existing !== null) {
                return $existing;
            }

            DailyReportGuard::ensureServiceRunning($contract);

            $today = now()->startOfDay();
            if ($date->gt($today)) {
                throw new DomainException('LKH tidak dapat diisi untuk tanggal yang akan datang.');
            }

            if ($date->lt($today->copy()->subDays(DailyReportGuard::MAX_BACKDATE_DAYS))) {
                throw new DomainException('LKH hanya dapat diisi paling lama '.DailyReportGuard::MAX_BACKDATE_DAYS.' hari ke belakang.');
            }

            $period = $contract->periodOn($date);
            if ($period === null) {
                throw new DomainException('Tanggal berada di luar masa kontrak.');
            }
            DailyReportGuard::ensurePeriodRunning($period);

            if (! $contract->isServiceDay($date)) {
                throw new DomainException('Tanggal ini bukan hari layanan kontrak.');
            }

            if ($contract->operatorOn($operator, $date) === null) {
                throw new DomainException('Operator tidak bertugas di kontrak ini pada tanggal tersebut.');
            }

            $report = $contract->dailyReports()->create([
                'period_id' => $period->id,
                'report_date' => $date->toDateString(),
                'operator_employee_id' => $operator->id,
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Draft->value),
            ]);

            $groups = MsServiceChecklistHd::query()->where('active', true)->ordered()
                ->with(['details' => fn ($query) => $query->where('active', true)])->get();

            foreach ($groups as $group) {
                foreach ($group->details as $task) {
                    $report->details()->create([
                        'checklist_dt_id' => $task->id,
                        'section' => $group->section,
                        'group_name' => $group->group_name,
                        'group_sequence' => $group->sequence,
                        'is_single_row' => $group->is_single_row,
                        'task_name' => $task->task_name,
                        'sequence' => $task->sequence,
                    ]);
                }
            }

            return $report;
        });
    }
}
