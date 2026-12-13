<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Teacher $teacher): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * An admin may not deactivate the account they are logged in with.
     * (Normally a teacher profile points at a teacher user, so this also
     * guards against a corrupted/mismatched profile-user link.)
     */
    public function deactivate(User $user, Teacher $teacher): bool
    {
        return $user->role === UserRole::Admin && $user->id !== $teacher->user_id;
    }

    public function reactivate(User $user, Teacher $teacher): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function resetPassword(User $user, Teacher $teacher): bool
    {
        return $user->role === UserRole::Admin;
    }
}
