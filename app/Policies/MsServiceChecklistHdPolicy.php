<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MsServiceChecklistHd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MsServiceChecklistHdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MsServiceChecklistHd');
    }

    public function view(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('View:MsServiceChecklistHd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MsServiceChecklistHd');
    }

    public function update(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('Update:MsServiceChecklistHd');
    }

    public function delete(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('Delete:MsServiceChecklistHd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MsServiceChecklistHd');
    }

    public function restore(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('Restore:MsServiceChecklistHd');
    }

    public function forceDelete(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('ForceDelete:MsServiceChecklistHd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MsServiceChecklistHd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MsServiceChecklistHd');
    }

    public function replicate(AuthUser $authUser, MsServiceChecklistHd $msServiceChecklistHd): bool
    {
        return $authUser->can('Replicate:MsServiceChecklistHd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MsServiceChecklistHd');
    }
}
