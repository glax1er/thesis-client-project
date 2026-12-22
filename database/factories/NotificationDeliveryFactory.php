<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Models\NotificationDelivery;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NotificationDelivery> */
class NotificationDeliveryFactory extends Factory
{
    public function definition(): array
    {
        return ['user_notification_id' => UserNotification::factory(), 'channel' => NotificationChannel::Sms, 'status' => NotificationDeliveryStatus::Pending, 'attempts' => 0, 'destination' => '+639171234567'];
    }
}
