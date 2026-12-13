<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Semester;
use App\Models\User;

class SemesterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Semester $semester): bool
    {
        return $user->role === UserRole::Admin;
    }
}
