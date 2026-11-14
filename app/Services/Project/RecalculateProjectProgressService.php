<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectHd;
use Illuminate\Support\Facades\DB;

class RecalculateProjectProgressService
{
    /** @return array{before: int, after: int} */
    public function execute(TransProjectHd $project): array
    {
        return DB::transaction(function () use ($project): array {
            [, $project] = ProjectMutation::lockProject($project);
            $before = $project->progress_percentage;
            $after = (int) $project->stages()
                ->where('status_id', ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value))
                ->sum('progress_weight');

            $project->update(['progress_percentage' => $after]);

            return ['before' => $before, 'after' => $after];
        });
    }
}
