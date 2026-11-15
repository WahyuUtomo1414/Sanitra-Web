<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectHd;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageProjectStagesService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
    ) {}

    /** @param array<int|string, array<string, mixed>> $stages */
    public function execute(TransProjectHd $project, array $stages): void
    {
        $stages = Validator::make(['stages' => array_values($stages)], [
            'stages' => ['required', 'array', 'min:1'],
            'stages.*.id' => ['nullable', 'integer', 'distinct'],
            'stages.*.work_name' => ['required', 'string', 'max:128'],
            'stages.*.work_detail' => ['nullable', 'array'],
            'stages.*.work_detail.*' => ['string', 'max:255'],
            'stages.*.progress_weight' => ['required', 'integer', 'between:1,100'],
            'stages.*.start_date' => ['nullable', 'date'],
            'stages.*.end_date' => ['nullable', 'date', 'after_or_equal:stages.*.start_date'],
        ])->validate()['stages'];

        DB::transaction(function () use ($project, $stages): void {
            [$order, $project] = ProjectMutation::lockProject($project);
            ProjectMutation::ensureRunning($project);
            if ($project->hasBilledTerm()) {
                throw new DomainException('Struktur tahap tidak dapat diubah setelah ada termin yang ditagih.');
            }
            if (array_sum(array_column($stages, 'progress_weight')) !== 100) {
                throw ValidationException::withMessages(['stages' => 'Total bobot tahap harus 100%.']);
            }

            $current = $project->stages()->withTrashed()->with('status')->lockForUpdate()->get()->keyBy('id');
            $kept = collect($stages)->pluck('id')->filter()->map(fn ($id): int => (int) $id);
            $active = $current->reject(fn ($stage): bool => $stage->trashed());

            if ($kept->diff($active->keys())->isNotEmpty()) {
                throw ValidationException::withMessages(['stages' => 'Tahap tidak termasuk project ini.']);
            }

            $temporarySequence = max((int) $current->max('sequence'), count($stages));
            foreach ($current as $stage) {
                $project->stages()->withTrashed()->whereKey($stage->id)->update(['sequence' => ++$temporarySequence]);
                $stage->sequence = $temporarySequence;
                $stage->syncOriginalAttribute('sequence');
                if (! $stage->trashed() && ! $kept->contains($stage->id)) {
                    if ($stage->isLocked() || $stage->status?->code === ProjectStageStatus::Completed->value) {
                        throw new DomainException('Tahap yang sudah selesai tidak dapat dihapus.');
                    }
                    $stage->delete();
                }
            }

            foreach ($stages as $index => $data) {
                $stage = $active->get($data['id'] ?? 0);
                if ($stage?->status?->code === ProjectStageStatus::Completed->value && $stage->progress_weight !== (int) $data['progress_weight']) {
                    throw new DomainException('Bobot tahap yang sudah selesai tidak dapat diubah.');
                }
                $attributes = [
                    'sequence' => $index + 1,
                    'work_name' => $data['work_name'],
                    'work_detail' => $data['work_detail'] ?? null,
                    'progress_weight' => $data['progress_weight'],
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                ];
                if ($stage !== null) {
                    $stage->update($attributes);
                } else {
                    $project->stages()->create([
                        ...$attributes,
                        'project_workflow_id' => null,
                        'status_id' => ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Draft->value),
                        'editable' => true,
                    ]);
                }
            }

            $progress = $this->recalculate->execute($project);
            if ($progress['before'] !== $progress['after']) {
                $this->checkTerms->execute($order, $progress['after']);
            }
        });
    }
}
