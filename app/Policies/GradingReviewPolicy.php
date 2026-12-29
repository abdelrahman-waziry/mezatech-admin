<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Decisions follow the access of the photo they belong to. */
class GradingReviewPolicy extends GradingPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GradingImage');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:GradingImage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Update:GradingImage');
    }
}
