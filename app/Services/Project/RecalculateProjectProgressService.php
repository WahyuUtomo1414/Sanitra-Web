<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectHd;
use Illuminate\Support\Facades\DB;

class RecalculateProjectProgressService
{
    /**
     * Konsultan/Konstruksi: jumlah bobot tahap selesai. Support Service: periode ditutup ÷ jumlah periode kontrak.
     *
     * @return array{before: int, after: int}
     */
    public function execute(TransProjectHd $project): array
    {
        return DB::transaction(function () use ($project): array {
            [, $project] = ProjectMutation::lockProject($project);
            $before = $project->progress_percentage;

            if ($project->isSupportService()) {
                $contract = $project->serviceContract;
                $after = $contract === null || $contract->period_count === 0
                    ? 0
                    : intdiv($contract->closedPeriodCount() * 100, $contract->period_count);

                $project->update(['progress_percentage' => $after]);

                return ['before' => $before, 'after' => $after];
            }

            $after = (int) $project->stages()
                ->where('status_id', ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value))
                ->sum('progress_weight');

            $project->update(['progress_percentage' => $after]);

            return ['before' => $before, 'after' => $after];
        });
    }
}
