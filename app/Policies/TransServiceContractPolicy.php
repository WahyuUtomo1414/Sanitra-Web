<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransServiceContract;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TransServiceContractPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TransServiceContract');
    }

    public function view(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('View:TransServiceContract');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TransServiceContract');
    }

    public function update(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('Update:TransServiceContract');
    }

    public function delete(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('Delete:TransServiceContract');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TransServiceContract');
    }

    public function restore(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('Restore:TransServiceContract');
    }

    public function forceDelete(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('ForceDelete:TransServiceContract');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TransServiceContract');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TransServiceContract');
    }

    public function replicate(AuthUser $authUser, TransServiceContract $transServiceContract): bool
    {
        return $authUser->can('Replicate:TransServiceContract');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TransServiceContract');
    }
}
