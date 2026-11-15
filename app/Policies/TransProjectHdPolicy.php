<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransProjectHd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TransProjectHdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TransProjectHd');
    }

    public function view(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('View:TransProjectHd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TransProjectHd');
    }

    public function update(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('Update:TransProjectHd');
    }

    public function delete(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('Delete:TransProjectHd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TransProjectHd');
    }

    public function restore(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('Restore:TransProjectHd');
    }

    public function forceDelete(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('ForceDelete:TransProjectHd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TransProjectHd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TransProjectHd');
    }

    public function replicate(AuthUser $authUser, TransProjectHd $transProjectHd): bool
    {
        return $authUser->can('Replicate:TransProjectHd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TransProjectHd');
    }
}
