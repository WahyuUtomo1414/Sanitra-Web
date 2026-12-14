<?php

namespace App\Services\Client;

use App\Enums\ProjectCategory;
use App\Models\TransProjectHd;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Satu-satunya pintu data Portal Client (docs/task/portal-client/02-akses-dan-scope.md): akun portal hanya melihat
 * project milik kliennya (P6) yang berkategori Konsultan atau Konstruksi (P3). Semua status ikut, termasuk Selesai
 * (P7); bila nanti dibatasi (mis. 6 bulan setelah selesai), ubah di sini saja.
 */
final class ClientPortalProjectScope
{
    /** @var list<ProjectCategory> */
    public const CATEGORIES = [ProjectCategory::Konsultan, ProjectCategory::Konstruksi];

    /**
     * Batasi query ke project portal milik `$user`. `$projectRelation` = relasi menuju TransProjectHd bila query-nya
     * bukan query project. User tanpa `client_id` mendapat hasil kosong, bukan semua data.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function apply(Builder $query, ?User $user, ?string $projectRelation = null): Builder
    {
        $clientId = $user?->client_id;
        if ($clientId === null) {
            return $query->whereRaw('1 = 0');
        }

        $constrain = fn (Builder $project): Builder => $project
            ->where($project->getModel()->qualifyColumn('client_id'), $clientId)
            ->whereHas('projectType', fn (Builder $type): Builder => $type->whereIn(
                'category',
                array_map(fn (ProjectCategory $category): string => $category->value, self::CATEGORIES),
            ));

        return $projectRelation === null
            ? $constrain($query)
            : $query->whereHas($projectRelation, $constrain);
    }

    /** @return Builder<TransProjectHd> */
    public static function projects(?User $user): Builder
    {
        return self::apply(TransProjectHd::query(), $user);
    }

    /**
     * Project portal milik `$user`; project klien lain atau Support Service menghasilkan 404.
     *
     * @throws ModelNotFoundException
     */
    public static function findProjectOrFail(?User $user, int|string $id): TransProjectHd
    {
        return self::projects($user)->whereKey($id)->firstOrFail();
    }
}
