<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\DeliverSms;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\MessageTemplate;
use App\Models\Semester;
use App\Services\Grading\GradeCalculator;
use App\Support\PhoneNumber;
use App\Support\TemplateRenderer;
use Illuminate\Support\Carbon;

class WeekWarningService
{
    public function __construct(
        private GradeCalculator $calculator,
        private TemplateRenderer $renderer,
    ) {}

    public function sendDueWarnings(?Carbon $today = null): int
    {
        $today ??= today();
        $dayOffset = (int) config('notifications.week_warning.day_offset', 28);
        $threshold = (string) config('notifications.week_warning.percent_threshold', 75);
        $minimumItems = (int) config('notifications.week_warning.min_counted_items', 2);
        $inApp = MessageTemplate::query()->where('event', 'week_warning')->where('channel', NotificationChannel::InApp)->where('is_active', true)->first();

        if (! $inApp) {
            return 0;
        }

        $sms = MessageTemplate::query()->where('event', 'week_warning')->where('channel', NotificationChannel::Sms)->where('is_active', true)->first();
        $warnings = 0;

        // ASSUMPTION: after day 28, check the first grading period in each current semester.
        $semesters = Semester::query()
            ->where('is_current', true)
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', $today->copy()->subDays($dayOffset))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->with(['classOfferings.gradingScheme.periods', 'classOfferings.section', 'classOfferings.subject'])
            ->get();

        foreach ($semesters as $semester) {
            foreach ($semester->classOfferings as $offering) {
                $firstPeriod = $offering->effectiveScheme()->periods->whereNull('parent_id')->sortBy('sequence')->first();

                if (! $firstPeriod) {
                    continue;
                }

                $classPeriod = ClassPeriod::query()
                    ->where('class_offering_id', $offering->id)
                    ->where('grading_period_id', $firstPeriod->id)
                    ->first();

                if (! $classPeriod) {
                    continue;
                }

                foreach ($offering->enrollments()->with(['student.user', 'student.guardians.user'])->get() as $enrollment) {
                    if ($this->qualifies($classPeriod, $enrollment, $threshold, $minimumItems)) {
                        $this->createWarning($semester, $classPeriod, $enrollment, $inApp, $sms);
                        $warnings++;
                    }
                }
            }
        }

        return $warnings;
    }

    private function qualifies(ClassPeriod $classPeriod, Enrollment $enrollment, string $threshold, int $minimumItems): bool
    {
        if (! $enrollment->student?->is_active || ! $enrollment->student->user?->is_active) {
            return false;
        }

        $result = $this->calculator->calculate($classPeriod, $enrollment);
        $countedItems = array_sum(array_map(fn (array $row) => (int) ($row['counted'] ?? 0), $result->breakdown));

        // ASSUMPTION: compare the untransmuted initial percentage with the warning threshold.
        return $result->initialGrade !== null
            && $countedItems >= $minimumItems
            && bccomp($result->initialGrade, $threshold, 2) < 0;
    }

    private function createWarning(Semester $semester, ClassPeriod $period, Enrollment $enrollment, MessageTemplate $inApp, ?MessageTemplate $sms): void
    {
        $student = $enrollment->student;
        $result = $this->calculator->calculate($period, $enrollment);
        $actions = $result->suggestedInterventions
            ->where('is_active', true)
            ->pluck('name')
            ->all();
        $values = [
            'student_name' => trim($student->first_name.' '.$student->last_name),
            'subject' => $period->classOffering->subject->title,
            'section' => $period->classOffering->section->code,
            'term' => $period->gradingPeriod->name,
            'term_grade' => $result->initialGrade,
            'status_label' => $result->statusLabel ?? 'Needs support',
            'actions' => implode(', ', $actions),
        ];
        $recipients = collect();

        if ($student->user?->is_active) {
            $recipients->push([$student->user, $student->contact_no]);
        }

        foreach ($student->guardians as $guardian) {
            if ($guardian->is_active && $guardian->user?->is_active) {
                $recipients->push([$guardian->user, $guardian->contact_no]);
            }
        }

        $dedupeKey = 'week-warning:'.$semester->id.':'.$period->id.':'.$enrollment->id;

        foreach ($recipients->unique(fn (array $recipient) => $recipient[0]->id)->values() as [$user, $phone]) {
            $notification = $user->userNotifications()->firstOrCreate(
                ['dedupe_key' => $dedupeKey],
                [
                    'type' => 'week_warning',
                    'title' => $this->renderer->render($inApp->title ?? '', $values),
                    'body' => $this->renderer->render($inApp->body, $values),
                    'data' => ['event' => 'week_warning', 'semester_id' => $semester->id, 'class_period_id' => $period->id, 'enrollment_id' => $enrollment->id, 'template_values' => $values],
                ],
            );
            $notification->deliveries()->firstOrCreate(
                ['channel' => NotificationChannel::InApp],
                ['status' => NotificationDeliveryStatus::Sent, 'sent_at' => now()],
            );

            $destination = PhoneNumber::normalize($phone);
            $delivery = $notification->deliveries()->firstOrCreate(
                ['channel' => NotificationChannel::Sms],
                $sms && $destination
                    ? ['status' => NotificationDeliveryStatus::Pending, 'destination' => $destination]
                    : ['status' => NotificationDeliveryStatus::Skipped, 'last_error' => 'no valid mobile number'],
            );

            if ($delivery->status === NotificationDeliveryStatus::Pending) {
                DeliverSms::dispatch($delivery->id);
            }
        }
    }
}
