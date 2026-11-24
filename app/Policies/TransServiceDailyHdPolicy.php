<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransServiceDailyHd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TransServiceDailyHdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TransServiceDailyHd');
    }

    public function view(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('View:TransServiceDailyHd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TransServiceDailyHd');
    }

    public function update(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('Update:TransServiceDailyHd');
    }

    public function delete(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('Delete:TransServiceDailyHd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TransServiceDailyHd');
    }

    public function restore(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('Restore:TransServiceDailyHd');
    }

    public function forceDelete(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('ForceDelete:TransServiceDailyHd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TransServiceDailyHd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TransServiceDailyHd');
    }

    public function replicate(AuthUser $authUser, TransServiceDailyHd $transServiceDailyHd): bool
    {
        return $authUser->can('Replicate:TransServiceDailyHd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TransServiceDailyHd');
    }
}
