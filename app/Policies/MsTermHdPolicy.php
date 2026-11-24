<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MsTermHd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MsTermHdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MsTermHd');
    }

    public function view(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('View:MsTermHd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MsTermHd');
    }

    public function update(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('Update:MsTermHd');
    }

    public function delete(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('Delete:MsTermHd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MsTermHd');
    }

    public function restore(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('Restore:MsTermHd');
    }

    public function forceDelete(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('ForceDelete:MsTermHd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MsTermHd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MsTermHd');
    }

    public function replicate(AuthUser $authUser, MsTermHd $msTermHd): bool
    {
        return $authUser->can('Replicate:MsTermHd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MsTermHd');
    }
}
