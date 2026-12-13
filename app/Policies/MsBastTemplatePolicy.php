<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MsBastTemplate;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MsBastTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MsBastTemplate');
    }

    public function view(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('View:MsBastTemplate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MsBastTemplate');
    }

    public function update(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('Update:MsBastTemplate');
    }

    public function delete(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('Delete:MsBastTemplate');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MsBastTemplate');
    }

    public function restore(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('Restore:MsBastTemplate');
    }

    public function forceDelete(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('ForceDelete:MsBastTemplate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MsBastTemplate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MsBastTemplate');
    }

    public function replicate(AuthUser $authUser, MsBastTemplate $msBastTemplate): bool
    {
        return $authUser->can('Replicate:MsBastTemplate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MsBastTemplate');
    }
}
