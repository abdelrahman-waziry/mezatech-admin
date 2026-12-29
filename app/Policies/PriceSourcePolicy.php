<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/** Shops and suppliers are switched off, never deleted. */
class PriceSourcePolicy extends HubPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceSource');
    }

    public function view(AuthUser $authUser): bool
    {
        return $authUser->can('View:PriceSource');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PriceSource');
    }

    public function update(AuthUser $authUser): bool
    {
        return $authUser->can('Update:PriceSource');
    }
}
