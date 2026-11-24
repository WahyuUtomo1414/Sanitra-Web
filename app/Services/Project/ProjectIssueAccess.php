<?php

namespace App\Services\Project;

use App\Enums\RoleName;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Siapa boleh mencatat dan menyelesaikan kendala project.
 *
 * Konsultan/Konstruksi: izin `CreateIssue` / `ResolveIssue` seperti sebelumnya.
 * Support Service: dicatat Finance (tunggakan) atau Teknis (kendala lapangan), dan hanya diselesaikan
 * oleh role yang sama dengan pembuatnya; Super Admin selalu boleh.
 */
final class ProjectIssueAccess
{
    /** @var array<int, RoleName> */
    private const SUPPORT_SERVICE_ROLES = [RoleName::Finance, RoleName::Teknis];

    public static function canOpen(TransProjectHd $project, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (! $project->isSupportService()) {
            return Gate::forUser($user)->allows('CreateIssue:TransProjectHd');
        }

        return self::isSuperAdmin($user)
            || $user->hasAnyRole(array_map(fn (RoleName $role): string => $role->value, self::SUPPORT_SERVICE_ROLES));
    }

    public static function canResolve(TransProjectIssue $issue, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $project = $issue->project;
        if (! $project->isSupportService()) {
            return Gate::forUser($user)->allows('ResolveIssue:TransProjectHd');
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $issue->raised_by_role !== null && $user->hasRole($issue->raised_by_role);
    }

    /**
     * Role yang dicatat sebagai pembuat kendala. Untuk Support Service dipilih role Finance/Teknis milik pengguna.
     */
    public static function raisedByRole(TransProjectHd $project, User $user): ?string
    {
        if ($project->isSupportService()) {
            foreach (self::SUPPORT_SERVICE_ROLES as $role) {
                if ($user->hasRole($role->value)) {
                    return $role->value;
                }
            }
        }

        return $user->getRoleNames()->first();
    }

    public static function resolverLabel(TransProjectIssue $issue): string
    {
        return $issue->raised_by_role ?? 'PPIC';
    }

    private static function isSuperAdmin(User $user): bool
    {
        return $user->hasRole(RoleName::SuperAdmin->value);
    }
}
