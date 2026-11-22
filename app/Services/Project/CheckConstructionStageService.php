<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Mencentang tahap project Konstruksi sebagai selesai (KS-03, KS-05, KS-06, KS-07).
 */
class CheckConstructionStageService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    public function execute(TransProjectDt $stage, ?string $completedDate = null, ?string $notes = null): TransProjectDt
    {
        $data = Validator::make(
            ['completed_date' => $completedDate, 'notes' => $notes],
            [
                'completed_date' => ['nullable', 'date', 'before_or_equal:today'],
                'notes' => ['nullable', 'string'],
            ],
            ['completed_date.before_or_equal' => 'Tanggal selesai tidak boleh di masa depan.'],
        )->validate();

        return DB::transaction(function () use ($stage, $data): TransProjectDt {
            [$order, $project] = ProjectMutation::lockProject($stage->project);

            if (! $project->isConstruction()) {
                throw new DomainException('Centang tahap hanya untuk project Konstruksi.');
            }

            ProjectMutation::ensureRunning($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->id);

            if ($stage->isLocked()) {
                throw new DomainException('Tahap sudah ditagih dan terkunci.');
            }

            if ($stage->isChecked()) {
                throw new DomainException('Tahap sudah dicentang.');
            }

            $notes = trim((string) ($data['notes'] ?? ''));
            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value);

            $stage->update([
                'status_id' => $after,
                'checked_at' => $data['completed_date'] ?? now()->toDateString(),
                'checked_by' => auth()->id(),
                'notes' => $notes !== '' ? $notes : $stage->notes,
            ]);

            $progress = $this->recalculate->execute($project);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Status, $before, $after, $progress, $notes !== '' ? $notes : null);
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }
}
