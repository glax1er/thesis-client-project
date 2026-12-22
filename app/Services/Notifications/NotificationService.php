<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\DeliverSms;
use App\Models\ClassPeriod;
use App\Models\MessageTemplate;
use App\Models\PeriodGrade;
use App\Support\PhoneNumber;
use App\Support\TemplateRenderer;

class NotificationService
{
    public function __construct(private TemplateRenderer $renderer) {}

    public function notifyTermPosted(ClassPeriod $period): void
    {
        $period->loadMissing(['classOffering.subject', 'classOffering.section', 'gradingPeriod']);
        $inApp = MessageTemplate::query()->where('event', 'term_posted')->where('channel', 'in_app')->where('is_active', true)->firstOrFail();
        $sms = MessageTemplate::query()->where('event', 'term_posted')->where('channel', 'sms')->where('is_active', true)->first();

        foreach ($period->periodGrades()->where('is_posted', true)->with(['enrollment.student.user', 'enrollment.student.guardians.user'])->get() as $grade) {
            $this->notifyGrade($period, $grade, $inApp, $sms);
        }
    }

    private function notifyGrade(ClassPeriod $period, PeriodGrade $grade, MessageTemplate $inApp, ?MessageTemplate $sms): void
    {
        $student = $grade->enrollment->student;
        $actions = $this->actionsFor($period, $grade);
        $recipients = collect();

        if ($student->is_active && $student->user?->is_active) {
            $recipients->push([$student->user, $student->contact_no]);
        }

        foreach ($student->guardians as $guardian) {
            if ($guardian->is_active && $guardian->user?->is_active) {
                $recipients->push([$guardian->user, $guardian->contact_no]);
            }
        }

        $values = [
            'student_name' => trim($student->first_name.' '.$student->last_name),
            'subject' => $period->classOffering->subject->title,
            'section' => $period->classOffering->section->code,
            'term' => $period->gradingPeriod->name,
            'term_grade' => $grade->total_grade,
            'status_label' => $grade->status_label,
            'actions' => implode(', ', $actions),
        ];

        foreach ($recipients->unique(fn (array $recipient) => $recipient[0]->id)->values() as [$user, $phone]) {
            $key = 'term-posted:'.$grade->id;
            $notification = $user->userNotifications()->firstOrCreate(
                ['dedupe_key' => $key],
                ['type' => 'term_posted', 'title' => $this->renderer->render($inApp->title ?? '', $values), 'body' => $this->renderer->render($inApp->body, $values), 'data' => ['period_grade_id' => $grade->id, 'class_period_id' => $period->id, 'template_values' => $values]],
            );

            $notification->deliveries()->firstOrCreate(
                ['channel' => NotificationChannel::InApp],
                ['status' => NotificationDeliveryStatus::Sent, 'sent_at' => now()],
            );

            $normalized = PhoneNumber::normalize($phone);
            $smsDelivery = $notification->deliveries()->firstOrCreate(
                ['channel' => NotificationChannel::Sms],
                $sms && $normalized
                    ? ['status' => NotificationDeliveryStatus::Pending, 'destination' => $normalized]
                    : ['status' => NotificationDeliveryStatus::Skipped, 'last_error' => 'no valid mobile number'],
            );

            if ($smsDelivery->status === NotificationDeliveryStatus::Pending) {
                DeliverSms::dispatch($smsDelivery->id);
            }
        }
    }

    /** @return array<int, string> */
    private function actionsFor(ClassPeriod $period, PeriodGrade $grade): array
    {
        $rule = $period->classOffering->effectiveStatusRules()->firstWhere('color', $grade->status_color);

        return $rule?->interventionTypes()->where('is_active', true)->orderBy('name')->pluck('name')->all() ?? [];
    }
}
