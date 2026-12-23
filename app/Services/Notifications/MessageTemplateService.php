<?php

namespace App\Services\Notifications;

use App\Models\MessageTemplate;
use App\Support\TemplateRenderer;
use Illuminate\Support\Collection;

class MessageTemplateService
{
    public const SMS_MAX = 320;

    // ASSUMPTION: both events may use every placeholder, because both supply all of these values.
    public const ALLOWED = [
        'term_posted' => TemplateRenderer::PLACEHOLDERS,
        'week_warning' => TemplateRenderer::PLACEHOLDERS,
    ];

    private const SAMPLE = [
        'student_name' => 'Ana Cruz',
        'subject' => 'General Mathematics',
        'section' => 'STEM 11A',
        'term' => 'Term 1',
        'term_grade' => '82',
        'status_label' => 'For Support',
        'actions' => 'Tutoring, Parent conference',
    ];

    public function __construct(private TemplateRenderer $renderer) {}

    /** @return array<int, string> */
    public function placeholders(string $event): array
    {
        return self::ALLOWED[$event] ?? [];
    }

    /** @return array<int, string> Placeholders in the text that the event does not allow. */
    public function unknownPlaceholders(string $event, string $text): array
    {
        preg_match_all('/\{([^{}]*)\}/', $text, $matches);

        return array_values(array_unique(array_diff($matches[1], $this->placeholders($event))));
    }

    /** @return array{title: string, body: string} */
    public function preview(?string $title, ?string $body): array
    {
        return [
            'title' => $this->renderer->render($title ?? '', self::SAMPLE),
            'body' => $this->renderer->render($body ?? '', self::SAMPLE),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function listing(): Collection
    {
        return MessageTemplate::query()->orderBy('event')->orderBy('channel')->get()
            ->map(fn (MessageTemplate $template) => [
                'id' => $template->id,
                'event' => $template->event,
                'channel' => $template->channel,
                'title' => $template->title,
                'is_active' => $template->is_active,
                'edit_url' => route('admin.message-templates.edit', $template, false),
            ]);
    }

    /** @param array{title?: string|null, body: string, is_active: bool|int|string} $data */
    public function update(MessageTemplate $template, array $data): void
    {
        // ASSUMPTION: an admin may switch any template off, even when that stops the event's notifications.
        $template->update([
            'title' => $template->channel === 'sms' ? null : $data['title'],
            'body' => $data['body'],
            'is_active' => (bool) $data['is_active'],
        ]);
    }
}
