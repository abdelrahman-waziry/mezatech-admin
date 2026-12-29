<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Photos come from the import command. Updating one means labelling or reviewing it. */
class GradingImagePolicy extends GradingPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GradingImage');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:GradingImage');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:GradingImage');
    }
}
