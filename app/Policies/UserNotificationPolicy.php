<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserNotification;

class UserNotificationPolicy
{
    public function update(User $user, UserNotification $userNotification): bool
    {
        return (int) $userNotification->user_id === (int) $user->id;
    }
}
