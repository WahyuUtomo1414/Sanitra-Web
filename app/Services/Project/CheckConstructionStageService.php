<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mencentang tahap project Konstruksi sebagai selesai (KS-03, KS-05, KS-06, KS-07). Hanya baris daun;
 * tahap induk otomatis selesai bila semua sub-pekerjaannya selesai (docs/task/konstruksi-bertingkat/04).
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

            StageTree::assertCheckableLeaf($stage);

            $completedDate = $data['completed_date'] ?? now()->toDateString();
            if (date('Y-m-d', strtotime((string) $completedDate)) < $project->start_date->toDateString()) {
                throw ValidationException::withMessages(['completed_date' => 'Tanggal selesai tidak boleh sebelum tanggal mulai project.']);
            }

            $notes = trim((string) ($data['notes'] ?? ''));
            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value);

            $stage->update([
                'status_id' => $after,
                'checked_at' => $completedDate,
                'checked_by' => auth()->id(),
                'notes' => $notes !== '' ? $notes : $stage->notes,
            ]);

            $parentChanged = StageTree::syncParentCompletion($stage);

            $progress = $this->recalculate->execute($project);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Status, $before, $after, $progress, $notes !== '' ? $notes : null);

            if ($parentChanged) {
                ProjectMutation::record($project, $stage->parent, ProjectMonitoringLogType::Status, $before, $after, $progress,
                    'Tahap selesai otomatis: semua sub-pekerjaan selesai.');
            }
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }
}
