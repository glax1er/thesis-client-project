<?php

namespace App\Jobs;

use App\Contracts\SmsGateway;
use App\Enums\NotificationDeliveryStatus;
use App\Models\MessageTemplate;
use App\Models\NotificationDelivery;
use App\Support\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class DeliverSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300, 900];

    public function __construct(public int $deliveryId) {}

    public function handle(SmsGateway $gateway, TemplateRenderer $renderer): void
    {
        $delivery = NotificationDelivery::with('userNotification')->findOrFail($this->deliveryId);

        if ($delivery->status === NotificationDeliveryStatus::Sent) {
            return;
        }

        $delivery->increment('attempts');
        try {
            $event = $delivery->userNotification->data['event'] ?? 'term_posted';
            $template = MessageTemplate::query()->where('event', $event)->where('channel', 'sms')->where('is_active', true)->firstOrFail();
            $gateway->send($delivery->destination ?? '', $renderer->render($template->body, $delivery->userNotification->data['template_values'] ?? []));
            $delivery->forceFill(['status' => NotificationDeliveryStatus::Sent, 'sent_at' => now(), 'last_error' => null])->save();
        } catch (Throwable $exception) {
            $delivery->forceFill(['last_error' => $exception->getMessage()])->save();
            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        NotificationDelivery::query()->whereKey($this->deliveryId)->update([
            'status' => NotificationDeliveryStatus::Failed->value,
            'last_error' => $exception?->getMessage(),
        ]);
    }
}
