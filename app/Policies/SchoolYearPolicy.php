<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SchoolYear;
use App\Models\User;

class SchoolYearPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, SchoolYear $schoolYear): bool
    {
        return $user->role === UserRole::Admin;
    }
}
