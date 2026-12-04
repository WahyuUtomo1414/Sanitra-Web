<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\ServiceDailyStatus;
use App\Models\TransServiceDailyHd;
use App\Services\Project\ProjectMutation;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pemeriksaan Supervisor atas LKH yang dikirim: verifikasi (masuk Laporan Pemeliharaan) atau tolak dengan alasan.
 */
class ReviewDailyReportService
{
    public function verify(TransServiceDailyHd $report): TransServiceDailyHd
    {
        return DB::transaction(function () use ($report): TransServiceDailyHd {
            $report = $this->reviewable($report);

            $report->update([
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Verified->value),
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejected_reason' => null,
            ]);

            return $report->refresh();
        });
    }

    public function reject(TransServiceDailyHd $report, string $reason): TransServiceDailyHd
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['rejected_reason' => 'Alasan penolakan wajib diisi.']);
        }

        return DB::transaction(function () use ($report, $reason): TransServiceDailyHd {
            $report = $this->reviewable($report);

            $report->update([
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Rejected->value),
                'rejected_reason' => $reason,
                'rejected_by' => auth()->id(),
                'rejected_at' => now(),
                'verified_by' => null,
                'verified_at' => null,
            ]);

            return $report->refresh();
        });
    }

    private function reviewable(TransServiceDailyHd $report): TransServiceDailyHd
    {
        $report = TransServiceDailyHd::query()->with(['contract', 'period', 'status'])->lockForUpdate()->findOrFail($report->id);

        DailyReportGuard::ensureServiceRunning($report->contract);
        DailyReportGuard::ensurePeriodRunning($report->period);

        if ($report->statusEnum() !== ServiceDailyStatus::Submitted) {
            throw new DomainException('Hanya LKH berstatus Dikirim yang dapat diperiksa.');
        }

        return $report;
    }
}
