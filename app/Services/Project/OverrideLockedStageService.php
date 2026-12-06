<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OverrideLockedStageService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    /**
     * `$completedDate` hanya dipakai project Konstruksi dengan status tujuan Completed (KS-03); Konsultan mengabaikannya.
     */
    public function execute(TransProjectDt $stage, ProjectStageStatus $newStatus, string $reason, ?string $completedDate = null): TransProjectDt
    {
        return DB::transaction(function () use ($stage, $newStatus, $reason, $completedDate): TransProjectDt {
            Gate::authorize('Override:TransProjectHd');
            [$order, $project] = ProjectMutation::lockProject($stage->project);
            ProjectMutation::ensureRunning($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->id);

            $isConstruction = $project->isConstruction();
            if (! $stage->isLocked()) {
                throw new DomainException($isConstruction
                    ? 'Tahap tidak terkunci; gunakan Centang Selesai atau Batal Centang.'
                    : 'Tahap tidak terkunci; gunakan Ubah Status.');
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan override wajib diisi.']);
            }

            if ($isConstruction) {
                StageTree::assertCheckableLeaf($stage);
            }

            if ($isConstruction && ! in_array($newStatus, [ProjectStageStatus::Draft, ProjectStageStatus::Completed], true)) {
                throw ValidationException::withMessages(['status' => 'Tahap Konstruksi hanya dapat diubah antara belum selesai dan selesai.']);
            }

            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, $newStatus->value);
            if ((int) $before === $after) {
                throw new DomainException('Pilih status tahap yang berbeda.');
            }

            $attributes = ['status_id' => $after, 'notes' => $reason];
            if ($isConstruction && $newStatus === ProjectStageStatus::Completed) {
                $data = Validator::make(
                    ['completed_date' => $completedDate],
                    ['completed_date' => ['nullable', 'date', 'before_or_equal:today']],
                    ['completed_date.before_or_equal' => 'Tanggal selesai tidak boleh di masa depan.'],
                )->validate();

                $attributes['checked_at'] = $data['completed_date'] ?? now()->toDateString();
                $attributes['checked_by'] = auth()->id();
            } elseif ($isConstruction) {
                $attributes['checked_at'] = null;
                $attributes['checked_by'] = null;
            }

            $stage->update($attributes);
            if ($isConstruction) {
                StageTree::syncParentCompletion($stage);
            }

            $progress = $this->recalculate->execute($project);
            ProjectMutation::ensureNotBelowPaidTerms($order, $progress);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Override, $before, $after, $progress, $reason);
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }
}
