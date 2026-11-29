<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\PlanningStatus;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Revisi planning (docs/task/konstruksi-bertingkat/06-kemudahan-input.md §6.2): planning Final versi terbaru
 * disalin menjadi versi + 1 berstatus Draft. Versi lama tetap utuh sebagai pembanding (baseline = versi 1).
 * Setiap baris menyimpan `revised_from_id` agar tahap pelaksanaan bisa disesuaikan saat revisi difinalisasi.
 */
class CreatePlanningRevisionService
{
    public function execute(TransProjectPlanningHd $planning, string $reason): TransProjectPlanningHd
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan revisi wajib diisi.']);
        }

        return DB::transaction(function () use ($planning, $reason): TransProjectPlanningHd {
            [, $project] = ProjectMutation::lockProject($planning->project);
            ProjectMutation::ensureRunning($project);

            $latest = $project->planning()->with('status')->lockForUpdate()->firstOrFail();
            if (! $latest->is($planning)) {
                throw new DomainException('Revisi hanya bisa dibuat dari planning versi terbaru.');
            }

            if ($latest->status?->code !== PlanningStatus::Final->value) {
                throw new DomainException('Planning versi terbaru masih Draft; lanjutkan revisi itu.');
            }

            $revision = $project->planning()->create([
                'version' => $latest->version + 1,
                'status_id' => ProjectMutation::statusId(PlanningStatus::type()->value, PlanningStatus::Draft->value),
                'notes' => $latest->notes,
                'revision_reason' => $reason,
            ]);

            $copies = [];
            foreach ($latest->stages()->get() as $stage) {
                /** @var TransProjectPlanningDt $stage */
                $copies[$stage->id] = $revision->stages()->create([
                    'parent_id' => $stage->parent_id !== null ? $copies[$stage->parent_id] ?? null : null,
                    'revised_from_id' => $stage->id,
                    'project_workflow_id' => $stage->project_workflow_id,
                    'sequence' => $stage->sequence,
                    'work_name' => $stage->work_name,
                    'work_detail' => $stage->work_detail,
                    'progress_weight' => $stage->progress_weight,
                    'start_date' => $stage->start_date,
                    'end_date' => $stage->end_date,
                    'notes' => $stage->notes,
                ])->id;
            }

            ProjectMutation::record($project, null, ProjectMonitoringLogType::Planning, $project->status_id, $project->status_id,
                ['before' => $project->progress_percentage, 'after' => $project->progress_percentage],
                sprintf('Revisi planning versi %d dibuat: %s', $revision->version, $reason));

            return $revision;
        });
    }
}
