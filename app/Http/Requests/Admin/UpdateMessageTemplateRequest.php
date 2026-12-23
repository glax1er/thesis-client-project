<?php

namespace App\Http\Requests\Admin;

use App\Services\Notifications\MessageTemplateService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMessageTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('messageTemplate')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $template = $this->route('messageTemplate');
        $isSms = $template->channel === 'sms';
        $placeholders = function (string $attribute, mixed $value, Closure $fail) use ($template): void {
            $unknown = app(MessageTemplateService::class)->unknownPlaceholders($template->event, (string) $value);

            if ($unknown !== []) {
                $fail('Unknown placeholder: {'.implode('}, {', $unknown).'}.');
            }
        };

        // ASSUMPTION: in-app titles are at most 150 characters and bodies at most 1000.
        return [
            'title' => $isSms ? ['nullable'] : ['required', 'string', 'max:150', $placeholders],
            'body' => ['required', 'string', 'max:'.($isSms ? MessageTemplateService::SMS_MAX : 1000), $placeholders],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
