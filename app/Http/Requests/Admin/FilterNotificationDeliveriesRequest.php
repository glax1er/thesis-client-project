<?php

namespace App\Http\Requests\Admin;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Models\NotificationDelivery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterNotificationDeliveriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', NotificationDelivery::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(NotificationDeliveryStatus::class)],
            'channel' => ['nullable', Rule::enum(NotificationChannel::class)],
        ];
    }
}
