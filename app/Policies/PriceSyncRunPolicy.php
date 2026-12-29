<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Whoever may change a source may start and stop its syncs. */
class PriceSyncRunPolicy extends HubPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceSyncRun');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:PriceSyncRun');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:PriceSource');
    }
}
