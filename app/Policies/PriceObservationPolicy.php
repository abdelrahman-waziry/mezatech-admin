<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PriceObservation;
use Illuminate\Foundation\Auth\User as AuthUser;

/** Collectors see and correct their own prices. Correcting means leaving a price out, never changing it. */
class PriceObservationPolicy extends HubPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceObservation');
    }

    public function view(AuthUser $authUser, ?PriceObservation $price = null): bool
    {
        return $authUser->can('View:PriceObservation') && $this->reaches($authUser, $price);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PriceObservation');
    }

    public function update(AuthUser $authUser, ?PriceObservation $price = null): bool
    {
        return $authUser->can('Update:PriceObservation')
            || ($price !== null && $authUser->can('Create:PriceObservation') && $this->reaches($authUser, $price));
    }

    private function reaches(AuthUser $authUser, ?PriceObservation $price): bool
    {
        return $authUser->can('Update:PriceObservation') || $price?->entered_by === $authUser->getKey();
    }
}
