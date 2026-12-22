<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewPortal(User $user, Student $student): bool
    {
        return $user->role === UserRole::Student && $user->id === $student->user_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Student $student): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * An admin may not deactivate the account they are logged in with.
     * (Normally a student profile points at a student user, so this also
     * guards against a corrupted/mismatched profile-user link.)
     */
    public function deactivate(User $user, Student $student): bool
    {
        return $user->role === UserRole::Admin && $user->id !== $student->user_id;
    }

    public function reactivate(User $user, Student $student): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function resetPassword(User $user, Student $student): bool
    {
        return $user->role === UserRole::Admin;
    }
}
