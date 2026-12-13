<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;

class SubjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Subject $subject): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function deactivate(User $user, Subject $subject): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function reactivate(User $user, Subject $subject): bool
    {
        return $user->role === UserRole::Admin;
    }
}
