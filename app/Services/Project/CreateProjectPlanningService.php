<?php

namespace App\Services\Project;

use App\Enums\Status\PlanningStatus;
use App\Models\MsProjectWorkflow;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningHd;
use DomainException;
use Illuminate\Support\Collection;

/**
 * Paket B (KS-09): project Konstruksi dengan flag planning aktif dibuat tanpa tahap;
 * sebagai gantinya dibuat planning versi 1 Draft dari master workflow.
 */
class CreateProjectPlanningService
{
    /** @param Collection<int, MsProjectWorkflow> $workflows */
    public function execute(TransProjectHd $project, Collection $workflows): TransProjectPlanningHd
    {
        if ($project->planning()->exists()) {
            throw new DomainException('Project sudah memiliki planning.');
        }

        $planning = $project->planning()->create([
            'version' => 1,
            'status_id' => ProjectMutation::statusId(PlanningStatus::type()->value, PlanningStatus::Draft->value),
        ]);

        foreach ($workflows as $workflow) {
            $planning->stages()->create([
                'project_workflow_id' => $workflow->id,
                'sequence' => $workflow->sequence,
                'work_name' => $workflow->name,
                'work_detail' => $workflow->work_detail,
                'progress_weight' => $workflow->progress_weight,
            ]);
        }

        return $planning;
    }
}
