<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\NotificationDelivery;
use App\Models\User;

class NotificationDeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function retry(User $user, NotificationDelivery $notificationDelivery): bool
    {
        return $user->role === UserRole::Admin;
    }
}
