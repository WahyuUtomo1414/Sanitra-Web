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
 * sebagai gantinya dibuat planning versi 1 Draft dari master workflow, termasuk sub-pekerjaannya
 * (docs/task/konstruksi-bertingkat/03-planning.md §3.1).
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

        $activeIds = $workflows->pluck('id');
        $planningIds = [];
        $sequence = 0;

        // Sub-pekerjaan ikut disalin bila tahap induknya juga aktif; parent_id dipetakan ke baris planning baru.
        foreach ($workflows->sortBy('sequence') as $workflow) {
            if ($workflow->parent_id !== null && ! $activeIds->contains($workflow->parent_id)) {
                continue;
            }

            $stage = $planning->stages()->create([
                'parent_id' => $workflow->parent_id !== null ? $planningIds[$workflow->parent_id] ?? null : null,
                'project_workflow_id' => $workflow->id,
                'sequence' => ++$sequence,
                'work_name' => $workflow->name,
                'work_detail' => $workflow->work_detail,
                'progress_weight' => $workflow->parent_id !== null ? 0 : $workflow->progress_weight,
            ]);
            $planningIds[$workflow->id] = $stage->id;
        }

        return $planning;
    }
}
