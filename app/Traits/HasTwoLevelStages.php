<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Tahap 2 level (Konstruksi): baris tanpa `parent_id` = tahap, dengan `parent_id` = sub-pekerjaan.
 * `sequence` tetap urutan datar per pemilik (sub-pekerjaan tepat di bawah tahapnya); nomor tampilan
 * `1`, `1.1` dihitung. Bobot sub-pekerjaan tidak disimpan: bobot tahap dibagi rata ke sub-pekerjaannya
 * (docs/task/konstruksi-bertingkat/01-struktur-data.md).
 *
 * Model pemakai wajib mengisi `stageOwnerColumn()` (kolom pemilik: tipe, planning, atau project).
 *
 * @mixin Model
 */
trait HasTwoLevelStages
{
    /** Kolom pemilik tahap, mis. `type_id`, `planning_hd_id`, `project_hd_id`. */
    abstract public static function stageOwnerColumn(): string;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id')->orderBy('sequence');
    }

    public function isSubStage(): bool
    {
        return $this->parent_id !== null;
    }

    /** Tahap yang punya sub-pekerjaan aktif (tidak terhapus). */
    public function isParent(): bool
    {
        return ! $this->isSubStage() && $this->activeChildrenCount() > 0;
    }

    /** Baris yang dicentang dan membawa bobot: sub-pekerjaan, atau tahap tanpa sub-pekerjaan. */
    public function isLeaf(): bool
    {
        return ! $this->isParent();
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeLeaves(Builder $query): void
    {
        $query->whereDoesntHave('children');
    }

    /**
     * Bobot yang dihitung ke progres: tahap tanpa sub = bobotnya; tahap ber-sub = 0; sub = bobot tahap ÷ jumlah sub.
     */
    public function effectiveWeight(): float
    {
        if ($this->isSubStage()) {
            $parent = $this->parent;
            $siblings = $parent?->activeChildrenCount() ?? 0;

            return $siblings > 0 ? (float) $parent->progress_weight / $siblings : 0.0;
        }

        return $this->isParent() ? 0.0 : (float) $this->progress_weight;
    }

    /**
     * Nomor tampilan satu baris. Untuk daftar, pakai `displayNumbers()` agar tidak N+1.
     */
    public function displayNumber(): string
    {
        $siblings = static::query()
            ->where(static::stageOwnerColumn(), $this->getAttribute(static::stageOwnerColumn()))
            ->orderBy('sequence')
            ->get(['id', 'parent_id', 'sequence']);

        return static::displayNumbers($siblings)[$this->getKey()] ?? (string) $this->sequence;
    }

    /**
     * Nomor tampilan untuk seluruh tahap satu pemilik.
     *
     * @param  Collection<int, static>  $stages  Tahap aktif satu pemilik (urutan apa pun).
     * @return array<int, string> id => `1`, `1.1`, …
     */
    public static function displayNumbers(Collection $stages): array
    {
        $ids = $stages->pluck('id');
        $numbers = [];
        $root = 0;
        $child = [];

        foreach ($stages->sortBy('sequence') as $stage) {
            $parentId = $stage->parent_id;

            if ($parentId !== null && $ids->contains($parentId) && isset($numbers[$parentId])) {
                $child[$parentId] = ($child[$parentId] ?? 0) + 1;
                $numbers[$stage->id] = $numbers[$parentId].'.'.$child[$parentId];

                continue;
            }

            $numbers[$stage->id] = (string) ++$root;
        }

        return $numbers;
    }

    /**
     * Bobot efektif seluruh tahap satu pemilik tanpa query tambahan.
     *
     * @param  Collection<int, static>  $stages  Tahap aktif satu pemilik.
     * @return array<int, float> id => bobot efektif
     */
    public static function effectiveWeights(Collection $stages): array
    {
        $byId = $stages->keyBy('id');
        $childCounts = $stages->whereNotNull('parent_id')
            ->filter(fn (Model $stage): bool => $byId->has($stage->parent_id))
            ->countBy('parent_id');

        return $stages->mapWithKeys(function (Model $stage) use ($byId, $childCounts): array {
            if ($stage->parent_id !== null && $byId->has($stage->parent_id)) {
                return [$stage->id => (float) $byId[$stage->parent_id]->progress_weight / $childCounts[$stage->parent_id]];
            }

            return [$stage->id => ($childCounts[$stage->id] ?? 0) > 0 ? 0.0 : (float) $stage->progress_weight];
        })->all();
    }

    private function activeChildrenCount(): int
    {
        if ($this->relationLoaded('children')) {
            return $this->children->count();
        }

        if (array_key_exists('children_count', $this->getAttributes())) {
            return (int) $this->getAttribute('children_count');
        }

        return $this->children()->count();
    }
}
