<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Fluent;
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
        $stages = $this->validateStages(array_values($stages), withStructure: true);

        DB::transaction(function () use ($project, $stages): void {
            [$order, $project] = ProjectMutation::lockProject($project);
            $this->ensureStagesEditable($project);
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
                    ...$this->stageDetails($data, $project),
                    'progress_weight' => $data['progress_weight'],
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

    /** @param array<int, int|string> $order */
    public function reorderStages(TransProjectHd $project, array $order): void
    {
        DB::transaction(function () use ($project, $order): void {
            [, $project] = ProjectMutation::lockProject($project);
            $this->ensureStagesEditable($project);

            $current = $project->stages()->withTrashed()->orderBy('sequence')->lockForUpdate()->get();
            $active = $current->reject(fn (TransProjectDt $stage): bool => $stage->trashed())->keyBy('id');
            $sequences = $active->pluck('sequence')->all();
            $invalidOrder = 'Daftar tahap berubah. Buka kembali pengaturan urutan dan coba lagi.';

            if (count($order) !== $active->count()) {
                throw new DomainException($invalidOrder);
            }

            $changes = [];
            foreach (array_values($order) as $index => $id) {
                $stage = (is_int($id) || is_string($id)) ? $active->pull($id) : null;
                if (! $stage instanceof TransProjectDt) {
                    throw new DomainException($invalidOrder);
                }

                if ($stage->sequence !== $sequences[$index]) {
                    $changes[] = [$stage, $sequences[$index]];
                }
            }

            // Free the occupied positions before swapping values in the unique sequence column.
            $temporarySequence = (int) $current->max('sequence');
            foreach ($changes as [$stage]) {
                $project->stages()->whereKey($stage->getKey())->update(['sequence' => ++$temporarySequence]);
            }
            foreach ($changes as [$stage, $sequence]) {
                $stage->update(['sequence' => $sequence]);
            }
        });
    }

    /** @param array<string, mixed> $data */
    public function updateStage(TransProjectHd $project, TransProjectDt $stage, array $data): void
    {
        [$details] = $this->validateStages([$data]);

        DB::transaction(function () use ($project, $stage, $details): void {
            [, $project] = ProjectMutation::lockProject($project);
            $this->ensureStagesEditable($project);
            $stage = $project->stages()->lockForUpdate()->findOrFail($stage->getKey());

            if ($stage->isLocked()) {
                throw new DomainException('Tahap sudah ditagih dan terkunci.');
            }

            $stage->update($this->stageDetails($details, $project));
        });
    }

    private function ensureStagesEditable(TransProjectHd $project): void
    {
        ProjectMutation::ensureRunning($project);

        // KS-13 dan KS-15: struktur tahap project Konstruksi berplanning mengikuti planning.
        if ($project->isConstruction() && $project->planning()->exists()) {
            throw new DomainException($project->hasFinalPlanning()
                ? 'Struktur tahap mengikuti planning final dan tidak dapat diubah.'
                : 'Tahap pelaksanaan dibuat dari planning. Susun tahap di halaman Planning.');
        }

        if ($project->hasBilledTerm()) {
            throw new DomainException('Struktur tahap tidak dapat diubah setelah ada termin yang ditagih.');
        }
    }

    /**
     * @param  list<array<string, mixed>>  $stages
     * @return list<array<string, mixed>>
     */
    private function validateStages(array $stages, bool $withStructure = false): array
    {
        $rules = [
            'stages' => ['required', 'array', 'min:1'],
            'stages.*.work_name' => ['required', 'string', 'max:128'],
            'stages.*.work_detail' => ['nullable', 'array'],
            'stages.*.work_detail.*' => ['string', 'max:255'],
            'stages.*.start_date' => ['nullable', 'date'],
            'stages.*.end_date' => ['nullable', 'date'],
        ];

        if ($withStructure) {
            $rules['stages.*.id'] = ['nullable', 'integer', 'distinct'];
            $rules['stages.*.progress_weight'] = ['required', 'integer', 'between:1,100'];
        }

        $location = $withStructure ? ' pada tahap ke-:position' : '';
        $validator = Validator::make(['stages' => $stages], $rules, [
            'stages.*.start_date.date' => "Tanggal Mulai{$location} tidak valid.",
            'stages.*.end_date.date' => "Tanggal Selesai{$location} tidak valid.",
            'stages.*.end_date.after_or_equal' => "Tanggal Selesai{$location} harus sama dengan atau setelah Tanggal Mulai.",
        ]);

        $validator->sometimes(
            'stages.*.end_date',
            'after_or_equal:stages.*.start_date',
            fn (Fluent $input, mixed $stage): bool => $stage instanceof Fluent
                && filled($stage->start_date) && filled($stage->end_date),
        );

        return $validator->validate()['stages'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function stageDetails(array $data, TransProjectHd $project): array
    {
        // Tanggal kosong memakai periode project sebagai bawaan rencana tahap.
        return [
            'work_name' => $data['work_name'],
            'work_detail' => $data['work_detail'] ?? null,
            'start_date' => filled($data['start_date'] ?? null) ? $data['start_date'] : $project->start_date,
            'end_date' => filled($data['end_date'] ?? null) ? $data['end_date'] : $project->end_date,
        ];
    }
}
