<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Creating a batch sends photos for labelling. Updating one means retrying it. */
class GradingBatchPolicy extends GradingPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GradingBatch');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:GradingBatch');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GradingBatch');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:GradingBatch');
    }
}
