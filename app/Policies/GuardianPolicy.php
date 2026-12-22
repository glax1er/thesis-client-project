<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    public function viewPortal(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Guardian && $user->id === $guardian->user_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin;
    }

    /**
     * An admin may not deactivate the account they are logged in with.
     * (Normally a guardian profile points at a guardian user, so this also
     * guards against a corrupted/mismatched profile-user link.)
     */
    public function deactivate(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin && $user->id !== $guardian->user_id;
    }

    public function reactivate(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function resetPassword(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function attachStudent(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function detachStudent(User $user, Guardian $guardian): bool
    {
        return $user->role === UserRole::Admin;
    }
}
