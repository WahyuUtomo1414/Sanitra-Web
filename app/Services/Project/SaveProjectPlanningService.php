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
     * Simpan satu tahap atau sub-pekerjaan. Tahap baru ditaruh di urutan terakhir; sub-pekerjaan baru
     * (`parent_id` diisi) di akhir tahapnya. Sub-pekerjaan tidak punya bobot sendiri (disimpan 0) dan
     * tanggal tahap yang punya sub-pekerjaan dihitung dari sub-pekerjaannya.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveStage(TransProjectPlanningHd $planning, array $data, ?TransProjectPlanningDt $stage = null): TransProjectPlanningDt
    {
        $parentId = $stage !== null ? $stage->parent_id : ($data['parent_id'] ?? null);
        $isSubStage = filled($parentId);
        $data = $this->validateStage($data, requiresWeight: ! $isSubStage);

        return $this->mutate($planning, function (TransProjectPlanningHd $planning, TransProjectHd $project) use ($data, $stage, $isSubStage, $parentId): TransProjectPlanningDt {
            $stage = $stage !== null ? $this->ownedStage($planning, $stage) : null;
            $hasChildren = $stage !== null && $stage->children()->exists();

            if ($hasChildren) {
                unset($data['start_date'], $data['end_date']);
            }

            $this->ensureWithinPeriod($data, $project->start_date->toDateString(), $project->end_date->toDateString());

            $attributes = [
                'work_name' => $data['work_name'],
                'work_detail' => filled($data['work_detail'] ?? null) ? array_values($data['work_detail']) : null,
                'progress_weight' => $isSubStage ? 0 : (int) $data['progress_weight'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'notes' => filled($data['notes'] ?? null) ? $data['notes'] : null,
            ];

            if ($stage !== null) {
                // Tahap yang punya sub-pekerjaan: tanggal dihitung, dan poinnya tidak ada di form.
                if ($hasChildren) {
                    unset($attributes['start_date'], $attributes['end_date']);

                    if (! array_key_exists('work_detail', $data)) {
                        unset($attributes['work_detail']);
                    }
                }

                $stage->update($attributes);
                $this->syncParentDates($planning);

                return $stage->refresh();
            }

            if ($isSubStage) {
                $parent = $planning->stages()->find($parentId);
                if ($parent === null) {
                    throw ValidationException::withMessages(['parent_id' => 'Tahap induk tidak termasuk planning ini.']);
                }

                StageTree::assertValidParent(new TransProjectPlanningDt(['planning_hd_id' => $planning->getKey()]), $parent, $project->projectType?->category, 'work_name');
            }

            $stage = $planning->stages()->create([
                ...$attributes,
                'parent_id' => $isSubStage ? (int) $parentId : null,
                'sequence' => (int) $planning->stages()->withTrashed()->max('sequence') + 1,
                'project_workflow_id' => null,
            ]);
            $this->resequence($planning, $this->treeOrder($planning));
            $this->syncParentDates($planning);

            return $stage->refresh();
        });
    }

    /**
     * Hapus tahap beserta sub-pekerjaannya, atau satu sub-pekerjaan.
     */
    public function deleteStage(TransProjectPlanningHd $planning, TransProjectPlanningDt $stage): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($stage): void {
            $stage = $this->ownedStage($planning, $stage);
            $this->ensureRemovable($stage);
            $stage->children()->get()->each(fn (TransProjectPlanningDt $child) => $this->ensureRemovable($child));
            $stage->children()->get()->each->delete();
            $stage->delete();
            $this->resequence($planning, $this->treeOrder($planning));
            $this->syncParentDates($planning);
        });
    }

    /**
     * Dipakai import Excel: hapus satu tahap beserta sub-pekerjaannya sebelum isi baru ditulis. Baris yang tetap
     * ada di file (kunci "induk|nama", huruf kecil) boleh dihapus walau sudah selesai, karena akan dibuat ulang
     * dan dihubungkan lagi ke baris versi sebelumnya.
     *
     * @param  list<string>  $keptKeys
     */
    public function deleteStageForImport(TransProjectPlanningHd $planning, TransProjectPlanningDt $stage, array $keptKeys): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($stage, $keptKeys): void {
            $stage = $this->ownedStage($planning, $stage);

            foreach ([...$stage->children()->get(), $stage] as $row) {
                $key = mb_strtolower(($row->parent_id !== null ? $stage->work_name : '').'|'.$row->work_name);
                if (! in_array($key, $keptKeys, true)) {
                    $this->ensureRemovable($row);
                }
                $row->delete();
            }
        });
    }

    /**
     * Revisi planning: baris yang tahap pelaksanaannya sudah selesai atau ditagih tidak boleh dihapus (06 §6.2).
     */
    private function ensureRemovable(TransProjectPlanningDt $stage): void
    {
        $execution = $stage->revisedFrom?->executionStage;

        if ($execution !== null && ($execution->isChecked() || $execution->isLocked())) {
            throw new DomainException(sprintf('"%s" sudah %s di pelaksanaan sehingga tidak boleh dihapus di revisi.',
                $stage->work_name, $execution->isLocked() ? 'ditagih' : 'selesai'));
        }
    }

    /**
     * Urutan dari seret-lepas. Tahap membawa sub-pekerjaannya; sub-pekerjaan hanya berpindah di dalam
     * tahapnya (posisi relatif terhadap saudaranya yang dipakai).
     *
     * @param  array<int, int|string>  $orderedIds  ID tahap aktif dalam urutan baru.
     */
    public function reorderStages(TransProjectPlanningHd $planning, array $orderedIds): void
    {
        $this->mutate($planning, function (TransProjectPlanningHd $planning) use ($orderedIds): void {
            $orderedIds = collect($orderedIds)->map(fn (int|string $id): int => (int) $id)->values();
            $stages = $planning->stages()->get(['id', 'parent_id', 'sequence']);

            if ($orderedIds->count() !== $stages->count() || $orderedIds->diff($stages->pluck('id'))->isNotEmpty()) {
                throw ValidationException::withMessages(['stages' => 'Urutan tahap tidak sesuai dengan planning ini.']);
            }

            $position = $orderedIds->flip();
            $this->resequence($planning, $this->treeOrder($planning, $stages->sortBy(fn (TransProjectPlanningDt $stage): int => $position[$stage->id])->values()));
        });
    }

    /**
     * Susun jadwal otomatis untuk baris daun yang belum bertanggal: berurutan (tidak tumpang tindih) mulai sehari
     * setelah baris bertanggal terakhir selesai (atau tanggal mulai project) sampai tanggal selesai project, dengan
     * durasi sebanding bobot efektifnya. Baris yang sudah bertanggal tidak diubah; tanggal tahap induk dihitung
     * ulang sesudahnya. Bila sisa hari lebih sedikit dari jumlah baris, jadwal memakai seluruh periode project.
     * Mengembalikan jumlah baris yang diisi.
     */
    public function fillEmptyDates(TransProjectPlanningHd $planning): int
    {
        return $this->mutate($planning, function (TransProjectPlanningHd $planning, TransProjectHd $project): int {
            $stages = $planning->stages()->lockForUpdate()->get();
            $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id')->unique();
            $weights = TransProjectPlanningDt::effectiveWeights($stages);
            $byId = $stages->keyBy('id');
            $leaves = collect($this->treeOrder($planning, $stages))
                ->reject(fn (int $id): bool => $parentIds->contains($id))
                ->map(fn (int $id): TransProjectPlanningDt => $byId[$id]);
            $empty = $leaves->filter(fn (TransProjectPlanningDt $stage): bool => $stage->start_date === null || $stage->end_date === null)->values();

            if ($empty->isEmpty()) {
                return 0;
            }

            $projectStart = $project->start_date->copy()->startOfDay();
            $projectEnd = $project->end_date->copy()->startOfDay();
            $lastEnd = $leaves->whereNotNull('end_date')->max('end_date');
            $windowStart = $lastEnd !== null && $lastEnd->lt($projectEnd) ? $lastEnd->copy()->addDay()->startOfDay() : $projectStart;
            $days = (int) $windowStart->diffInDays($projectEnd) + 1;
            if ($days < $empty->count()) {
                $windowStart = $projectStart;
                $days = (int) $projectStart->diffInDays($projectEnd) + 1;
            }

            $total = $empty->sum(fn (TransProjectPlanningDt $stage): float => max($weights[$stage->id] ?? 0.0, 0.0));
            $share = fn (TransProjectPlanningDt $stage): float => $total > 0 ? max($weights[$stage->id] ?? 0.0, 0.0) / $total : 1 / $empty->count();

            $cumulative = 0.0;
            $nextFrom = 0;
            foreach ($empty as $index => $stage) {
                $from = min($nextFrom, $days - 1);
                $cumulative += $share($stage);
                $to = $index === $empty->count() - 1 ? $days - 1 : max($from, (int) round($cumulative * $days) - 1);
                $nextFrom = $to + 1;

                $stage->update([
                    'start_date' => $stage->start_date ?? $windowStart->copy()->addDays(min($from, $days - 1)),
                    'end_date' => $stage->end_date ?? $windowStart->copy()->addDays(min($to, $days - 1)),
                ]);
            }

            $this->syncParentDates($planning);

            return $empty->count();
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
            ->leaves()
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
     * @param  Collection<int, int>|list<int>  $orderedIds
     */
    private function resequence(TransProjectPlanningHd $planning, Collection|array $orderedIds): void
    {
        $all = $planning->stages()->withTrashed()->get(['id', 'sequence']);
        $temporary = (int) $all->max('sequence') + $all->count();

        foreach ($all as $stage) {
            $planning->stages()->withTrashed()->whereKey($stage->id)->update(['sequence' => ++$temporary]);
        }

        foreach (collect($orderedIds)->values() as $index => $id) {
            $planning->stages()->whereKey($id)->update(['sequence' => $index + 1]);
        }
    }

    /**
     * ID tahap aktif dalam urutan datar: tiap tahap langsung diikuti sub-pekerjaannya.
     *
     * @param  Collection<int, TransProjectPlanningDt>|null  $stages  Urutan sumber; bawaan urutan sekarang.
     * @return list<int>
     */
    private function treeOrder(TransProjectPlanningHd $planning, ?Collection $stages = null): array
    {
        $stages ??= $planning->stages()->get(['id', 'parent_id', 'sequence']);
        $ids = $stages->pluck('id');
        $isChild = fn (TransProjectPlanningDt $stage): bool => $stage->parent_id !== null && $ids->contains($stage->parent_id);

        $order = [];
        foreach ($stages->reject($isChild) as $root) {
            $order[] = $root->id;
            foreach ($stages->filter(fn (TransProjectPlanningDt $stage): bool => $isChild($stage) && $stage->parent_id === $root->id) as $child) {
                $order[] = $child->id;
            }
        }

        return $order;
    }

    /**
     * Tanggal tahap yang punya sub-pekerjaan = Mulai paling awal s.d. Selesai paling akhir sub-pekerjaannya.
     */
    private function syncParentDates(TransProjectPlanningHd $planning): void
    {
        $stages = $planning->stages()->get(['id', 'parent_id', 'start_date', 'end_date']);

        foreach ($stages->whereNotNull('parent_id')->groupBy('parent_id') as $parentId => $children) {
            $parent = $stages->firstWhere('id', $parentId);
            if ($parent === null) {
                continue;
            }

            $start = $children->pluck('start_date')->filter()->min();
            $end = $children->pluck('end_date')->filter()->max();

            if ($parent->start_date?->toDateString() !== $start?->toDateString() || $parent->end_date?->toDateString() !== $end?->toDateString()) {
                $planning->stages()->whereKey($parentId)->update(['start_date' => $start, 'end_date' => $end]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validateStage(array $data, bool $requiresWeight = true): array
    {
        $rules = [
            'work_name' => ['required', 'string', 'max:128'],
            'work_detail' => ['nullable', 'array'],
            'work_detail.*' => ['string', 'max:255'],
            'progress_weight' => $requiresWeight ? ['required', 'integer', 'between:1,100'] : ['nullable'],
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
