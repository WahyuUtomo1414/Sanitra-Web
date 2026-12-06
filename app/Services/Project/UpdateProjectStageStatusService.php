<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProjectStageStatusService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    public function execute(TransProjectDt $stage, ProjectStageStatus $newStatus, ?string $notes = null): TransProjectDt
    {
        return DB::transaction(function () use ($stage, $newStatus, $notes): TransProjectDt {
            [$order, $project] = ProjectMutation::lockProject($stage->project);

            if ($project->isConstruction()) {
                throw new DomainException('Project Konstruksi memakai centang tahap, bukan ubah status.');
            }

            ProjectMutation::ensureRunning($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->id);

            if ($stage->isLocked()) {
                throw new DomainException('Tahap sudah ditagih dan terkunci.');
            }

            $currentStatus = ProjectStageStatus::from($stage->status->code);
            if ($currentStatus === $newStatus) {
                throw new DomainException('Pilih status tahap yang berbeda.');
            }

            $notes = trim((string) $notes);
            if ($notes === '' && ($newStatus === ProjectStageStatus::Blocked || $this->rank($newStatus) < $this->rank($currentStatus))) {
                throw ValidationException::withMessages(['notes' => 'Catatan wajib diisi saat tahap terkendala atau status dimundurkan.']);
            }

            $before = $stage->status_id;
            $after = ProjectMutation::statusId(ProjectStageStatus::type()->value, $newStatus->value);
            $stage->update([
                'status_id' => $after,
                'notes' => $notes !== '' ? $notes : $stage->notes,
                ...$this->fillMissingDates($stage, $newStatus),
            ]);

            $progress = $this->recalculate->execute($project);
            ProjectMutation::ensureNotBelowPaidTerms($order, $progress);
            ProjectMutation::record($project, $stage, ProjectMonitoringLogType::Status, $before, $after, $progress, $notes !== '' ? $notes : null);
            $this->checkTerms->execute($order, $progress['after']);
            $this->complete->execute($project);

            return $stage->refresh();
        });
    }

    /**
     * Tahap tanpa tanggal (misalnya data lama): mulai dicatat saat Sedang Dikerjakan, selesai saat Selesai.
     *
     * @return array{start_date?: string, end_date?: string}
     */
    private function fillMissingDates(TransProjectDt $stage, ProjectStageStatus $newStatus): array
    {
        $dates = [];
        $today = today()->toDateString();

        if (in_array($newStatus, [ProjectStageStatus::OnProgress, ProjectStageStatus::Completed], true) && $stage->start_date === null) {
            $dates['start_date'] = $today;
        }

        if ($newStatus === ProjectStageStatus::Completed && $stage->end_date === null) {
            $dates['end_date'] = $today;
        }

        return $dates;
    }

    private function rank(ProjectStageStatus $status): int
    {
        return match ($status) {
            ProjectStageStatus::Draft => 0,
            ProjectStageStatus::OnProgress, ProjectStageStatus::Blocked => 1,
            ProjectStageStatus::Completed => 2,
        };
    }
}
