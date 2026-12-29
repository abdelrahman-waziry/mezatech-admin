<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Refuses everything the grading screens do not offer. Filament allows an
 * action when its policy method is missing, so each one is spelled out here.
 *
 * Run shield:generate with --ignore-existing-policies, or it replaces these files.
 */
abstract class GradingPolicy
{
    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function forceDelete(AuthUser $authUser): bool
    {
        return false;
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restore(AuthUser $authUser): bool
    {
        return false;
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function replicate(AuthUser $authUser): bool
    {
        return false;
    }

    public function reorder(AuthUser $authUser): bool
    {
        return false;
    }
}
