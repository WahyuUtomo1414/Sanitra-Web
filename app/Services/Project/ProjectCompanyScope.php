<?php

namespace App\Services\Project;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Teknis hanya melihat project perusahaannya sendiri (keputusan pemilik project, 6 Desember 2026): Teknis
 * Sanitra Sapta Utama hanya project Konsultan, Teknis Almahyra hanya Konstruksi, dan seterusnya, karena tipe project
 * menunjuk perusahaan pelaksananya. Super Admin, Admin, Marketing, Finance, dan PPIC tetap melihat semua.
 */
final class ProjectCompanyScope
{
    /** @var array<int, RoleName> */
    private const ALL_COMPANY_ROLES = [RoleName::SuperAdmin, RoleName::Admin, RoleName::Marketing, RoleName::Finance, RoleName::Ppic];

    /**
     * Perusahaan yang boleh dilihat pengguna, atau null bila pengguna melihat semua perusahaan. Teknis tanpa data
     * karyawan mendapat 0 sehingga tidak melihat project apa pun.
     */
    public static function companyIdFor(?User $user): ?int
    {
        if ($user === null || ! $user->hasRole(RoleName::Teknis->value)) {
            return null;
        }

        if ($user->hasAnyRole(array_map(fn (RoleName $role): string => $role->value, self::ALL_COMPANY_ROLES))) {
            return null;
        }

        return (int) ($user->employee?->company_id ?? 0);
    }

    /**
     * Batasi query ke project perusahaan pengguna. `$projectRelation` = relasi menuju TransProjectHd (mis. `project`
     * atau `contract.project`); null bila query-nya sendiri query project.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function apply(Builder $query, ?string $projectRelation = null, ?User $user = null): Builder
    {
        $companyId = self::companyIdFor($user ?? auth()->user());
        if ($companyId === null) {
            return $query;
        }

        if ($projectRelation === null) {
            return $query->where($query->getModel()->qualifyColumn('company_id'), $companyId);
        }

        return $query->whereRelation($projectRelation, 'company_id', $companyId);
    }
}
