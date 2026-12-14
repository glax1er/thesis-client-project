<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\WeightProfile;

class WeightProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, WeightProfile $weightProfile): bool
    {
        return $user->role === UserRole::Admin;
    }
}
