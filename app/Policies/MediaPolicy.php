<?php

declare(strict_types=1);

namespace App\Policies;

use Awcodes\Curator\Models\Media;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MediaPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny');
    }

    public function view(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'View');
    }

    public function create(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'Create');
    }

    public function update(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'Update');
    }

    public function delete(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'Delete');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny');
    }

    public function restore(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'Restore');
    }

    public function forceDelete(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'ForceDelete');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny');
    }

    public function replicate(AuthUser $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'Replicate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $this->allows($authUser, 'Reorder');
    }

    /**
     * Images belong to the content, so whoever may do something with news may
     * do it with the library, unless the role has its own media permission.
     */
    private function allows(AuthUser $authUser, string $ability): bool
    {
        return $authUser->can("{$ability}:Media") || $authUser->can("{$ability}:NewsModel");
    }
}
