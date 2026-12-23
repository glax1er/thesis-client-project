<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\MessageTemplate;
use App\Models\User;

class MessageTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, MessageTemplate $messageTemplate): bool
    {
        return $user->role === UserRole::Admin;
    }
}
