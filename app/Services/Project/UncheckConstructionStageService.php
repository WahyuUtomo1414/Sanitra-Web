<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan centang tahap project Konstruksi; alasan wajib (KS-04, KS-06, KS-07).
 * Termin yang sudah Siap Ditagih tidak ikut mundur (perilaku CheckTermReadyToBillService).
 */
class UncheckConstructionStageService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    public function execute(TransProjectDt $stage, string $reason): TransProjectDt
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan batal centang wajib diisi.']);
        }

        return DB::transaction(function () use ($stage, $reason): TransProjectDt {
            [$order, $project] = ProjectMutation::lockProject($stage->project);

            if (! $project->isConstruction()) {
                throw new DomainException('Centang tahap hanya untuk project Konstruksi.');
            }

            ProjectMutation::ensureRunning($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->id);

            if ($stage->isLocked()) {
                throw new DomainException('Tahap sudah ditagih dan terkunci.');
            }

            if (! $stage->isChecked()) {
                throw new DomainException('Tahap belum dicentang.');
            }

            StageTree::assertCheckableLeaf($stage);

            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Draft->value);

            $stage->update([
                'status_id' => $after,
                'checked_at' => null,
                'checked_by' => null,
                'notes' => $reason,
            ]);

            $parentChanged = StageTree::syncParentCompletion($stage);

            $progress = $this->recalculate->execute($project);
            ProjectMutation::ensureNotBelowPaidTerms($order, $progress);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Status, $before, $after, $progress, $reason);

            if ($parentChanged) {
                ProjectMutation::record($project, $stage->parent, ProjectMonitoringLogType::Status, $before, $after, $progress,
                    'Tahap kembali belum selesai: sub-pekerjaan dibatalkan.');
            }
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }
}
