<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GradingPeriod;
use App\Models\User;

class GradingPeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, GradingPeriod $gradingPeriod): bool
    {
        return $user->role === UserRole::Admin;
    }
}
