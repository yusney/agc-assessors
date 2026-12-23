<?php

declare(strict_types=1);

namespace App\Policies;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class NewsletterSubscriberModelPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:NewsletterSubscriberModel');
    }

    public function view(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('View:NewsletterSubscriberModel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NewsletterSubscriberModel');
    }

    public function update(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('Update:NewsletterSubscriberModel');
    }

    public function delete(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('Delete:NewsletterSubscriberModel');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:NewsletterSubscriberModel');
    }

    public function restore(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('Restore:NewsletterSubscriberModel');
    }

    public function forceDelete(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('ForceDelete:NewsletterSubscriberModel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:NewsletterSubscriberModel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:NewsletterSubscriberModel');
    }

    public function replicate(AuthUser $authUser, NewsletterSubscriberModel $newsletterSubscriberModel): bool
    {
        return $authUser->can('Replicate:NewsletterSubscriberModel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:NewsletterSubscriberModel');
    }
}
