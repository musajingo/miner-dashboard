<?php

namespace App\Policies;

use App\Models\Miner;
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

    public function view(User $user, Miner $miner): bool
    {
        return $this->owns($user, $miner);
    }

    public function update(User $user, Miner $miner): bool
    {
        return $this->owns($user, $miner);
    }

    private function owns(User $user, Miner $miner): bool
    {
        return $user->id === $miner->user_id;
    }
}
