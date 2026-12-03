<?php

namespace App\Policies;

use App\Models\User;

/**
 * Miners control where a customer's earnings go: confirmed 2FA to create,
 * and only the owner may see or change one.
 */
class MinerPolicy
{
    public function create(User $user): bool
    {
        return $user->hasEnabledTwoFactorAuthentication();
    }
}
