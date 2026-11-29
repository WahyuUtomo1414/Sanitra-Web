<?php

namespace App\Services\Project;

use App\Enums\ProjectCategory;
use App\Traits\HasTwoLevelStages;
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
}
