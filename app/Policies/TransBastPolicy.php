<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TransBast;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TransBastPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TransBast');
    }

    public function view(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('View:TransBast');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TransBast');
    }

    public function update(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('Update:TransBast');
    }

    public function delete(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('Delete:TransBast');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TransBast');
    }

    public function restore(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('Restore:TransBast');
    }

    public function forceDelete(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('ForceDelete:TransBast');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TransBast');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TransBast');
    }

    public function replicate(AuthUser $authUser, TransBast $transBast): bool
    {
        return $authUser->can('Replicate:TransBast');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TransBast');
    }
}
