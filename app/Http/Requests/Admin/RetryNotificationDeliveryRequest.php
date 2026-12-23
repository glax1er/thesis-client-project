<?php

namespace App\Http\Requests\Admin;

use App\Services\Notifications\DeliveryLogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RetryNotificationDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('retry', $this->route('notificationDelivery')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! app(DeliveryLogService::class)->canRetry($this->route('notificationDelivery'))) {
                $validator->errors()->add('delivery', 'Only failed SMS deliveries can be retried.');
            }
        }];
    }
}
