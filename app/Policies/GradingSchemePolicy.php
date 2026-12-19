<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GradingScheme;
use App\Models\User;

class GradingSchemePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, GradingScheme $gradingScheme): bool
    {
        return $user->role === UserRole::Admin;
    }
}
