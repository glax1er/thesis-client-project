<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InterventionType;
use App\Models\User;

class InterventionTypePolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, InterventionType $interventionType): bool
    {
        return $user->role === UserRole::Admin;
    }
}
