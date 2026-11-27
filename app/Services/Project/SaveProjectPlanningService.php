<?php

namespace App\Services\Project;

use App\Enums\Status\PlanningStatus;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Carbon\CarbonInterface;
use Closure;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Paket B (KS-10): mengubah planning Draft per tahap (tambah, ubah, hapus, urutkan) dari tabel halaman
 * Planning. Draf boleh disimpan dengan total bobot ≠ 100 atau tanggal kosong; kelengkapan dipaksa saat
 * finalisasi. Tanggal yang sudah diisi harus berada di dalam periode project.
 */
class SaveProjectPlanningService
{
    /**
     * Simpan satu tahap. Tahap baru ditaruh di urutan terakhir.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveStage(TransProjectPlanningHd $planning, array $data, ?TransProjectPlanningDt $stage = null): TransProjectPlanningDt
    {
        $data = $this->validateStage($data);

        return $this->mutate($planning, function (TransProjectPlanningHd $planning, TransProjectHd $project) use ($data, $stage): TransProjectPlanningDt {
            $this->ensureWithinPeriod($data, $project->start_date->toDateString(), $project->end_date->toDateString());

            $attributes = [
                'work_name' => $data['work_name'],
                'work_detail' => filled($data['work_detail'] ?? null) ? array_values($data['work_detail']) : null,
                'progress_weight' => (int) $data['progress_weight'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
            ];

            if ($stage !== null) {
                $stage = $this->ownedStage($planning, $stage);
                $stage->update($attributes);

                return $stage;
            }

            $stage = $planning->stages()->create([
                ...$attributes,
                'sequence' => (int) $planning->stages()->withTrashed()->max('sequence') + 1,
                'project_workflow_id' => null,
            ]);
            $this->resequence($planning, $planning->stages()->pluck('id'));

            return $stage->refresh();
        });
    }

    public function deleteStage(TransProjectPlanningHd $planning, TransProjectPlanningDt $stage): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($stage): void {
            $this->ownedStage($planning, $stage)->delete();
            $this->resequence($planning, $planning->stages()->pluck('id'));
        });
    }

    /**
     * @param  array<int, int|string>  $orderedIds  ID tahap aktif dalam urutan baru.
     */
    public function reorderStages(TransProjectPlanningHd $planning, array $orderedIds): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($orderedIds): void {
            $orderedIds = collect($orderedIds)->map(fn (int|string $id): int => (int) $id)->values();
            $activeIds = $planning->stages()->pluck('id');

            if ($orderedIds->count() !== $activeIds->count() || $orderedIds->diff($activeIds)->isNotEmpty()) {
                throw ValidationException::withMessages(['stages' => 'Urutan tahap tidak sesuai dengan planning ini.']);
            }

            $this->resequence($planning, $orderedIds);
        });
    }

    /**
     * Isi tanggal tahap yang masih kosong, berurutan: Mulai = sehari setelah tahap sebelumnya selesai
     * (lihat nextStartDate), Selesai = tanggal selesai project. Mengembalikan jumlah tahap yang diisi.
     */
    public function fillEmptyDates(TransProjectPlanningHd $planning): int
    {
        return $this->mutate($planning, function (TransProjectPlanningHd $planning, TransProjectHd $project): int {
            $filled = 0;
            $previousEnd = null;

            foreach ($planning->stages()->lockForUpdate()->get() as $stage) {
                if ($stage->start_date === null || $stage->end_date === null) {
                    $stage->update([
                        'start_date' => $stage->start_date ?? self::nextStartDate($previousEnd, $project),
                        'end_date' => $stage->end_date ?? $project->end_date,
                    ]);
                    $filled++;
                }

                $previousEnd = $stage->end_date ?? $previousEnd;
            }

            return $filled;
        });
    }

    /**
     * Tanggal Mulai bawaan untuk tahap baru atau tahap tanpa tanggal: sehari setelah tahap terakhir sebelum
     * urutan $beforeSequence (null = semua tahap) yang punya tanggal selesai. Hanya nilai bawaan; PPIC tetap
     * boleh mengubahnya, termasuk menyusun tahap yang tumpang tindih.
     */
    public function suggestedStartDate(TransProjectPlanningHd $planning, TransProjectHd $project, ?int $beforeSequence = null): CarbonInterface
    {
        $previousEnd = $planning->stages()
            ->when($beforeSequence !== null, fn ($query) => $query->where('sequence', '<', $beforeSequence))
            ->whereNotNull('end_date')
            ->reorder('sequence', 'desc')
            ->first()?->end_date;

        return self::nextStartDate($previousEnd, $project);
    }

    /**
     * Sehari setelah $previousEnd agar tidak ada hari yang dihitung dua tahap di Kurva S. Tanpa tahap
     * sebelumnya, atau bila hasilnya melewati tanggal selesai project, kembali ke tanggal mulai project.
     */
    private static function nextStartDate(?CarbonInterface $previousEnd, TransProjectHd $project): CarbonInterface
    {
        $next = $previousEnd?->copy()->addDay();

        return $next !== null && $next->lte($project->end_date) ? $next : $project->start_date->copy();
    }

    public function saveNotes(TransProjectPlanningHd $planning, ?string $notes): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($notes): void {
            $planning->update(['notes' => filled($notes) ? $notes : null]);
        });
    }

    /**
     * Kunci project dan planning, pastikan project berjalan dan planning masih Draft, lalu jalankan perubahan.
     *
     * @template TResult
     *
     * @param  Closure(TransProjectPlanningHd, TransProjectHd): TResult  $callback
     * @return TResult
     */
    private function mutate(TransProjectPlanningHd $planning, Closure $callback): mixed
    {
        return DB::transaction(function () use ($planning, $callback): mixed {
            [, $project] = ProjectMutation::lockProject($planning->project);
            ProjectMutation::ensureRunning($project);
            $planning = TransProjectPlanningHd::query()->with('status')->lockForUpdate()->findOrFail($planning->getKey());

            if ($planning->status?->code !== PlanningStatus::Draft->value) {
                throw new DomainException('Planning final tidak dapat diubah.');
            }

            return $callback($planning, $project);
        });
    }

    private function ownedStage(TransProjectPlanningHd $planning, TransProjectPlanningDt $stage): TransProjectPlanningDt
    {
        $owned = $planning->stages()->lockForUpdate()->find($stage->getKey());

        if ($owned === null) {
            throw ValidationException::withMessages(['stages' => 'Tahap tidak termasuk planning ini.']);
        }

        return $owned;
    }

    /**
     * Beri urutan 1..n sesuai daftar ID. Semua urutan lama, termasuk milik tahap terhapus (soft delete tetap
     * terkena unique (planning_hd_id, sequence)), dipindah dulu ke angka sementara di atas urutan tertinggi.
     * Tahap terhapus tetap di angka sementara itu.
     *
     * @param  Collection<int, int>  $orderedIds
     */
    private function resequence(TransProjectPlanningHd $planning, Collection $orderedIds): void
    {
        $all = $planning->stages()->withTrashed()->get(['id', 'sequence']);
        $temporary = (int) $all->max('sequence') + $all->count();

        foreach ($all as $stage) {
            $planning->stages()->withTrashed()->whereKey($stage->id)->update(['sequence' => ++$temporary]);
        }

        foreach ($orderedIds->values() as $index => $id) {
            $planning->stages()->whereKey($id)->update(['sequence' => $index + 1]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validateStage(array $data): array
    {
        $rules = [
            'work_name' => ['required', 'string', 'max:128'],
            'work_detail' => ['nullable', 'array'],
            'work_detail.*' => ['string', 'max:255'],
            'progress_weight' => ['required', 'integer', 'between:1,100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];

        if (filled($data['start_date'] ?? null) && filled($data['end_date'] ?? null)) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }

        return Validator::make($data, $rules, [
            'work_name.required' => 'Nama tahap wajib diisi.',
            'progress_weight.required' => 'Bobot wajib diisi.',
            'progress_weight.between' => 'Bobot harus 1 sampai 100.',
            'end_date.after_or_equal' => 'Tanggal Selesai harus sama dengan atau setelah Tanggal Mulai.',
        ])->validate();
    }

    /** @param  array<string, mixed>  $stage */
    private function ensureWithinPeriod(array $stage, string $projectStart, string $projectEnd): void
    {
        foreach (['start_date' => 'Tanggal Mulai', 'end_date' => 'Tanggal Selesai'] as $field => $label) {
            $date = filled($stage[$field] ?? null) ? date('Y-m-d', strtotime((string) $stage[$field])) : null;

            if ($date !== null && ($date < $projectStart || $date > $projectEnd)) {
                throw ValidationException::withMessages([$field => sprintf('%s berada di luar periode project.', $label)]);
            }
        }
    }
}
