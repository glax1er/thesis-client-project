<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GradeComponent;
use App\Models\User;

class GradeComponentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, GradeComponent $gradeComponent): bool
    {
        return $user->role === UserRole::Admin;
    }
}
