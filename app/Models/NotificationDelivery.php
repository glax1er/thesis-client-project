<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use Database\Factories\NotificationDeliveryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    /** @use HasFactory<NotificationDeliveryFactory> */
    use HasFactory;

    protected $fillable = ['user_notification_id', 'channel', 'status', 'attempts', 'destination', 'last_error', 'sent_at'];

    protected function casts(): array
    {
        return ['channel' => NotificationChannel::class, 'status' => NotificationDeliveryStatus::class, 'attempts' => 'integer', 'sent_at' => 'datetime'];
    }

    public function userNotification(): BelongsTo
    {
        return $this->belongsTo(UserNotification::class);
    }
}
