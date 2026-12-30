<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LaptopPriceRule;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class LaptopPriceRulePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:LaptopPriceRule');
    }

    public function view(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('View:LaptopPriceRule');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:LaptopPriceRule');
    }

    public function update(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('Update:LaptopPriceRule');
    }

    public function delete(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('Delete:LaptopPriceRule');
    }

    public function restore(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('Restore:LaptopPriceRule');
    }

    public function forceDelete(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('ForceDelete:LaptopPriceRule');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:LaptopPriceRule');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:LaptopPriceRule');
    }

    public function replicate(AuthUser $authUser, LaptopPriceRule $laptopPriceRule): bool
    {
        return $authUser->can('Replicate:LaptopPriceRule');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:LaptopPriceRule');
    }
}
