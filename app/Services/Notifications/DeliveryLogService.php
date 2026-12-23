<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\DeliverSms;
use App\Models\NotificationDelivery;
use Illuminate\Pagination\LengthAwarePaginator;

class DeliveryLogService
{
    /** @param array{status?: string|null, channel?: string|null} $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return NotificationDelivery::query()
            ->with('userNotification.user:id,name')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['channel'] ?? null, fn ($query, $channel) => $query->where('channel', $channel))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (NotificationDelivery $delivery) => [
                'id' => $delivery->id,
                'recipient' => $delivery->userNotification->user->name,
                'channel' => $delivery->channel->value,
                'status' => $delivery->status->value,
                'attempts' => $delivery->attempts,
                'destination' => $this->mask($delivery->destination),
                'last_error' => $this->scrub($delivery->last_error),
                'sent_at' => $delivery->sent_at?->toIso8601String(),
                'retry_url' => $this->canRetry($delivery)
                    ? route('admin.notification-deliveries.retry', $delivery, false)
                    : null,
            ]);
    }

    public function canRetry(NotificationDelivery $delivery): bool
    {
        return $delivery->channel === NotificationChannel::Sms
            && $delivery->status === NotificationDeliveryStatus::Failed;
    }

    public function retry(NotificationDelivery $delivery): void
    {
        // The status condition stops a double click from queueing the SMS twice.
        $reset = NotificationDelivery::query()
            ->whereKey($delivery->id)
            ->where('status', NotificationDeliveryStatus::Failed)
            ->update(['status' => NotificationDeliveryStatus::Pending, 'last_error' => null]);

        if ($reset === 1) {
            DeliverSms::dispatch($delivery->id);
        }
    }

    public function mask(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        return str_repeat('*', max(strlen($phone) - 4, 0)).substr($phone, -4);
    }

    /** Gateway errors can quote the number, so mask any long digit run. */
    private function scrub(?string $error): ?string
    {
        if ($error === null) {
            return null;
        }

        return preg_replace_callback('/\+?\d{9,}/', fn (array $match) => $this->mask($match[0]), $error);
    }
}
