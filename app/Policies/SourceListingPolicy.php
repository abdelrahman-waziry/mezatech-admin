<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Update means deciding which part a listing is. */
class SourceListingPolicy extends HubPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SourceListing');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:SourceListing');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:SourceListing');
    }
}
