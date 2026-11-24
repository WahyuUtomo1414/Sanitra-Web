<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\ServiceDailyStatus;
use App\Models\TransServiceDailyDt;
use App\Models\TransServiceDailyHd;
use App\Services\Project\ProjectMutation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengirim LKH ke Supervisor: semua baris wajib berisi kondisi dan status; keterangan wajib untuk Kurang/Rusak.
 */
class SubmitDailyReportService
{
    public function execute(TransServiceDailyHd $report): TransServiceDailyHd
    {
        return DB::transaction(function () use ($report): TransServiceDailyHd {
            $report = TransServiceDailyHd::query()->with(['contract', 'period'])->lockForUpdate()->findOrFail($report->id);
            SaveDailyReportService::ensureEditable($report);

            $details = $report->details()->get();

            $incomplete = $details->filter(fn (TransServiceDailyDt $detail): bool => $detail->condition === null || $detail->work_status === null);
            if ($incomplete->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'rows' => sprintf('Masih ada %d pekerjaan yang belum diisi kondisi dan statusnya.', $incomplete->count()),
                ]);
            }

            $missingRemarks = $details->filter(fn (TransServiceDailyDt $detail): bool => $detail->condition->needsRemarks() && blank($detail->remarks));
            if ($missingRemarks->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'rows' => 'Keterangan wajib diisi untuk pekerjaan berkondisi Kurang atau Rusak: '.$missingRemarks->pluck('task_name')->implode(', ').'.',
                ]);
            }

            $report->update([
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Submitted->value),
                'submitted_at' => now(),
            ]);

            return $report->refresh();
        });
    }
}
