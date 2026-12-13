<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ClassOffering;
use App\Models\User;

class ClassOfferingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, ClassOffering $classOffering): bool
    {
        return $user->role === UserRole::Admin;
    }
}
