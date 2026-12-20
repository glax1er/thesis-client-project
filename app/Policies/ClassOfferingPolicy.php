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

    public function teach(User $user, ClassOffering $classOffering): bool
    {
        $teacher = $user->role === UserRole::Teacher ? $user->teacher : null;

        return $teacher !== null
            && $classOffering->teacher_id !== null
            && (int) $classOffering->teacher_id === (int) $teacher->id;
    }
}
