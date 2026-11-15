<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MsBastItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MsBastItemPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MsBastItem');
    }

    public function view(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('View:MsBastItem');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MsBastItem');
    }

    public function update(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('Update:MsBastItem');
    }

    public function delete(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('Delete:MsBastItem');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MsBastItem');
    }

    public function restore(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('Restore:MsBastItem');
    }

    public function forceDelete(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('ForceDelete:MsBastItem');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MsBastItem');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MsBastItem');
    }

    public function replicate(AuthUser $authUser, MsBastItem $msBastItem): bool
    {
        return $authUser->can('Replicate:MsBastItem');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MsBastItem');
    }
}
