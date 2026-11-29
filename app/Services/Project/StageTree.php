<?php

namespace App\Services\Project;

use App\Enums\ProjectCategory;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Traits\HasTwoLevelStages;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tahap 2 level yang dijaga service (bukan hanya UI): sub-pekerjaan hanya untuk Konstruksi,
 * induk satu pemilik, induk harus tahap level 1, dan tahap yang punya sub-pekerjaan tidak bisa
 * dijadikan sub-pekerjaan.
 */
class StageTree
{
    /**
     * @param  Model&HasTwoLevelStages  $stage  Baris yang disimpan (baru atau lama), sudah berisi kolom pemilik.
     * @param  (Model&HasTwoLevelStages)|null  $parent  Induk yang dipilih; null = tahap level 1 (selalu boleh).
     *
     * @throws ValidationException
     */
    public static function assertValidParent(Model $stage, ?Model $parent, ?ProjectCategory $category, string $field = 'parent_id'): void
    {
        if ($parent === null) {
            return;
        }

        $fail = fn (string $message) => throw ValidationException::withMessages([$field => $message]);

        if ($category !== ProjectCategory::Konstruksi) {
            $fail('Sub-pekerjaan hanya untuk alur kerja Konstruksi.');
        }

        $ownerColumn = $stage::stageOwnerColumn();
        if ($parent::class !== $stage::class || (int) $parent->getAttribute($ownerColumn) !== (int) $stage->getAttribute($ownerColumn)) {
            $fail('Tahap induk harus berasal dari daftar tahap yang sama.');
        }

        if ($stage->exists && $parent->is($stage)) {
            $fail('Tahap tidak bisa menjadi induk dirinya sendiri.');
        }

        if ($parent->parent_id !== null) {
            $fail('Sub-pekerjaan tidak bisa punya sub-pekerjaan lagi (maksimal 2 level).');
        }

        if ($stage->exists && $stage->children()->exists()) {
            $fail('Tahap ini punya sub-pekerjaan sehingga tidak bisa dijadikan sub-pekerjaan.');
        }
    }

    /**
     * Status tahap induk pelaksanaan mengikuti sub-pekerjaannya (K5): Selesai bila semua sub aktif selesai,
     * dengan tanggal selesai = tanggal selesai sub paling akhir; kembali belum selesai bila salah satu dibatalkan.
     * Dipanggil di dalam transaksi setelah status daun berubah. Mengembalikan true bila status induk berubah.
     */
    public static function syncParentCompletion(TransProjectDt $leaf): bool
    {
        if ($leaf->parent_id === null) {
            return false;
        }

        $parent = TransProjectDt::query()->lockForUpdate()->find($leaf->parent_id);
        if ($parent === null) {
            return false;
        }

        $completedId = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value);
        $children = $parent->children()->get(['id', 'status_id', 'checked_at', 'checked_by']);
        $allDone = $children->isNotEmpty() && $children->every(fn (TransProjectDt $child): bool => (int) $child->status_id === $completedId);
        $isDone = (int) $parent->status_id === $completedId;

        if ($allDone && ! $isDone) {
            $last = $children->sortBy('checked_at')->last();
            $parent->update([
                'status_id' => $completedId,
                'checked_at' => $last?->checked_at,
                'checked_by' => auth()->id() ?? $last?->checked_by,
            ]);

            return true;
        }

        if (! $allDone && $isDone) {
            $parent->update([
                'status_id' => ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Draft->value),
                'checked_at' => null,
                'checked_by' => null,
            ]);

            return true;
        }

        return false;
    }

    /**
     * Tahap pelaksanaan yang punya sub-pekerjaan tidak dicentang langsung.
     *
     * @throws DomainException
     */
    public static function assertCheckableLeaf(TransProjectDt $stage): void
    {
        if ($stage->children()->exists()) {
            throw new DomainException('Tahap ini dihitung otomatis dari sub-pekerjaannya. Centang sub-pekerjaannya.');
        }
    }
}
