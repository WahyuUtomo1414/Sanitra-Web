<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OverrideLockedStageService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    public function execute(TransProjectDt $stage, ProjectStageStatus $newStatus, string $reason): TransProjectDt
    {
        return DB::transaction(function () use ($stage, $newStatus, $reason): TransProjectDt {
            Gate::authorize('Override:TransProjectHd');
            [$order, $project] = ProjectMutation::lockProject($stage->project);
            ProjectMutation::ensureRunning($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->id);

            if (! $stage->isLocked()) {
                throw new DomainException('Tahap tidak terkunci; gunakan Ubah Status.');
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan override wajib diisi.']);
            }

            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, $newStatus->value);
            if ((int) $before === $after) {
                throw new DomainException('Pilih status tahap yang berbeda.');
            }

            $stage->update(['status_id' => $after, 'notes' => $reason]);
            $progress = $this->recalculate->execute($project);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Override, $before, $after, $progress, $reason);
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }
}
