<?php

namespace App\Services\Project;

use App\Enums\Status\PlanningStatus;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Fluent;
use Illuminate\Validation\ValidationException;

/**
 * Paket B (KS-10): menyimpan seluruh isi repeater planning Draft sekaligus. Draf boleh
 * disimpan dengan total bobot ≠ 100 atau tanggal kosong; kelengkapan dipaksa saat finalisasi.
 */
class SaveProjectPlanningService
{
    /** @param array<int|string, array<string, mixed>> $stages */
    public function execute(TransProjectPlanningHd $planning, array $stages, ?string $notes): void
    {
        $stages = $this->validateStages(array_values($stages));

        DB::transaction(function () use ($planning, $stages, $notes): void {
            [, $project] = ProjectMutation::lockProject($planning->project);
            ProjectMutation::ensureRunning($project);
            $planning = TransProjectPlanningHd::query()->with('status')->lockForUpdate()->findOrFail($planning->getKey());

            if ($planning->status?->code !== PlanningStatus::Draft->value) {
                throw new DomainException('Planning final tidak dapat diubah.');
            }

            $this->ensureWithinPeriod($stages, $project->start_date->toDateString(), $project->end_date->toDateString());

            $current = $planning->stages()->withTrashed()->lockForUpdate()->get()->keyBy('id');
            $active = $current->reject(fn (TransProjectPlanningDt $stage): bool => $stage->trashed());
            $kept = collect($stages)->pluck('id')->filter()->map(fn ($id): int => (int) $id);

            if ($kept->diff($active->keys())->isNotEmpty()) {
                throw ValidationException::withMessages(['stages' => 'Tahap tidak termasuk planning ini.']);
            }

            // Kosongkan urutan lama lebih dulu agar unique (planning_hd_id, sequence) tidak bentrok.
            $temporarySequence = max((int) $current->max('sequence'), count($stages));
            foreach ($current as $stage) {
                $planning->stages()->withTrashed()->whereKey($stage->id)->update(['sequence' => ++$temporarySequence]);
                if (! $stage->trashed() && ! $kept->contains($stage->id)) {
                    $stage->delete();
                }
            }

            foreach ($stages as $index => $data) {
                $attributes = [
                    'sequence' => $index + 1,
                    'work_name' => $data['work_name'],
                    'work_detail' => $data['work_detail'] ?? null,
                    'progress_weight' => (int) $data['progress_weight'],
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ];
                $stage = $active->get((int) ($data['id'] ?? 0));

                if ($stage !== null) {
                    $stage->refresh()->update($attributes);
                } else {
                    $planning->stages()->create([...$attributes, 'project_workflow_id' => null]);
                }
            }

            $planning->update(['notes' => filled($notes) ? $notes : null]);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $stages
     * @return list<array<string, mixed>>
     */
    private function validateStages(array $stages): array
    {
        $validator = Validator::make(['stages' => $stages], [
            'stages' => ['required', 'array', 'min:1'],
            'stages.*.id' => ['nullable', 'integer', 'distinct'],
            'stages.*.work_name' => ['required', 'string', 'max:128'],
            'stages.*.work_detail' => ['nullable', 'array'],
            'stages.*.work_detail.*' => ['string', 'max:255'],
            'stages.*.progress_weight' => ['required', 'integer', 'between:1,100'],
            'stages.*.start_date' => ['nullable', 'date'],
            'stages.*.end_date' => ['nullable', 'date'],
            'stages.*.notes' => ['nullable', 'string'],
        ], [
            'stages.required' => 'Planning harus memiliki minimal satu tahap.',
            'stages.*.work_name.required' => 'Nama tahap ke-:position wajib diisi.',
            'stages.*.progress_weight.required' => 'Bobot tahap ke-:position wajib diisi.',
            'stages.*.progress_weight.between' => 'Bobot tahap ke-:position harus 1 sampai 100.',
            'stages.*.start_date.date' => 'Tanggal Mulai pada tahap ke-:position tidak valid.',
            'stages.*.end_date.date' => 'Tanggal Selesai pada tahap ke-:position tidak valid.',
            'stages.*.end_date.after_or_equal' => 'Tanggal Selesai pada tahap ke-:position harus sama dengan atau setelah Tanggal Mulai.',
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
     * Tanggal yang sudah diisi harus berada di dalam periode project, termasuk saat Draft.
     *
     * @param  list<array<string, mixed>>  $stages
     */
    private function ensureWithinPeriod(array $stages, string $projectStart, string $projectEnd): void
    {
        foreach ($stages as $index => $stage) {
            foreach (['start_date' => 'Tanggal Mulai', 'end_date' => 'Tanggal Selesai'] as $field => $label) {
                $date = filled($stage[$field] ?? null) ? date('Y-m-d', strtotime((string) $stage[$field])) : null;

                if ($date !== null && ($date < $projectStart || $date > $projectEnd)) {
                    throw ValidationException::withMessages([
                        'stages' => sprintf('%s pada tahap ke-%d berada di luar periode project.', $label, $index + 1),
                    ]);
                }
            }
        }
    }
}
