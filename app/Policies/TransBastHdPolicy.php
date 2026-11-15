<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransBastHd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TransBastHdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TransBastHd');
    }

    public function view(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('View:TransBastHd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TransBastHd');
    }

    public function update(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('Update:TransBastHd');
    }

    public function delete(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('Delete:TransBastHd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TransBastHd');
    }

    public function restore(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('Restore:TransBastHd');
    }

    public function forceDelete(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('ForceDelete:TransBastHd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TransBastHd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TransBastHd');
    }

    public function replicate(AuthUser $authUser, TransBastHd $transBastHd): bool
    {
        return $authUser->can('Replicate:TransBastHd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TransBastHd');
    }
}
