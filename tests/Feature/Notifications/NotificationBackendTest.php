<?php

use App\Contracts\SmsGateway;
use App\Enums\ClassPeriodStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Events\TermSubmitted;
use App\Exceptions\IncompleteGradesException;
use App\Jobs\DeliverSms;
use App\Listeners\SendTermNotifications;
use App\Models\ClassPeriod;
use App\Models\Guardian;
use App\Models\MessageTemplate;
use App\Models\NotificationDelivery;
use App\Models\PeriodGrade;
use App\Models\Student;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Grading\PeriodGradeService;
use App\Services\Notifications\LogSmsGateway;
use App\Services\Notifications\NotificationService;
use App\Support\PhoneNumber;
use App\Support\TemplateRenderer;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

it('normalizes supported Philippine mobile number forms', function (string $phone) {
    expect(PhoneNumber::normalize($phone))->toBe('+639171234567');
})->with(['09171234567', '9171234567', '639171234567', '+639171234567', '+63 917-123-4567']);

it('rejects unsupported phone numbers', function (?string $phone) {
    expect(PhoneNumber::normalize($phone))->toBeNull();
})->with([null, '', '0917123456', '08171234567', '+14155552671', '6391712345678']);

it('renders only the approved template placeholders', function () {
    $rendered = app(TemplateRenderer::class)->render(
        'Hi {student_name}, {unknown} {actions}',
        ['student_name' => 'Ana', 'actions' => 'Tutoring', 'unknown' => 'unsafe'],
    );

    expect($rendered)->toBe('Hi Ana, {unknown} Tutoring');
});

it('creates one notification per active student and guardian and dedupes reruns', function () {
    Queue::fake();
    $world = calculatorWorld();
    calculatorUniformScores($world, '90');
    $student = $world['enrollment']->student;
    $student->update(['contact_no' => '09171234567']);
    $guardianA = Guardian::factory()->create(['contact_no' => '09171112222']);
    $guardianB = Guardian::factory()->create(['contact_no' => '09173334444']);
    $inactive = Guardian::factory()->inactive()->create(['contact_no' => '09175556666']);
    $student->guardians()->attach([$guardianA->id, $guardianB->id, $inactive->id]);
    $other = Student::factory()->create(['contact_no' => '09178889999']);
    $otherEnrollment = $other->enrollments()->create(['section_id' => $world['offering']->section_id, 'semester_id' => $world['offering']->semester_id, 'status' => 'enrolled']);
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'in_app', 'title' => '{subject} {term}', 'body' => '{student_name} {status_label} {actions}']);
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'sms', 'body' => '{student_name} {subject} {term} {term_grade} {status_label} {actions}']);
    PeriodGrade::create(['class_period_id' => $world['classPeriod']->id, 'enrollment_id' => $world['enrollment']->id, 'total_grade' => 90, 'status_color' => 'Green', 'status_label' => 'On Track', 'is_posted' => true]);
    PeriodGrade::create(['class_period_id' => $world['classPeriod']->id, 'enrollment_id' => $otherEnrollment->id, 'total_grade' => 90, 'status_color' => 'Green', 'status_label' => 'On Track', 'is_posted' => false]);

    app(NotificationService::class)->notifyTermPosted($world['classPeriod']);
    app(NotificationService::class)->notifyTermPosted($world['classPeriod']);

    expect(UserNotification::count())->toBe(3)
        ->and(NotificationDelivery::where('channel', 'in_app')->where('status', 'sent')->count())->toBe(3)
        ->and(NotificationDelivery::where('channel', 'sms')->where('status', 'pending')->count())->toBe(3)
        ->and(NotificationDelivery::where('destination', '+639171112222')->exists())->toBeTrue()
        ->and(NotificationDelivery::where('destination', '+639171234567')->exists())->toBeTrue();
});

it('skips sms when there is no valid recipient number', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '90');
    $world['enrollment']->student->update(['contact_no' => 'not a phone']);
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'in_app', 'title' => 'Term', 'body' => '{student_name}']);
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'sms', 'body' => '{student_name}']);
    PeriodGrade::create(['class_period_id' => $world['classPeriod']->id, 'enrollment_id' => $world['enrollment']->id, 'total_grade' => 90, 'status_color' => 'Green', 'status_label' => 'On Track', 'is_posted' => true]);

    app(NotificationService::class)->notifyTermPosted($world['classPeriod']);

    expect(NotificationDelivery::where('channel', 'sms')->first()->status)->toBe(NotificationDeliveryStatus::Skipped)
        ->and(NotificationDelivery::where('channel', 'sms')->first()->last_error)->toBe('no valid mobile number');
});

it('sends an sms delivery once and ignores it after success', function () {
    $gateway = new class implements SmsGateway
    {
        public int $calls = 0;

        public function send(string $to, string $message): void
        {
            $this->calls++;
        }
    };
    app()->instance(SmsGateway::class, $gateway);
    $notification = UserNotification::factory()->create();
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'sms', 'body' => 'SMS {student_name}']);
    $delivery = NotificationDelivery::factory()->create(['user_notification_id' => $notification->id, 'channel' => NotificationChannel::Sms, 'status' => NotificationDeliveryStatus::Pending, 'destination' => '+639171234567']);

    (new DeliverSms($delivery->id))->handle($gateway, app(TemplateRenderer::class));
    (new DeliverSms($delivery->id))->handle($gateway, app(TemplateRenderer::class));

    expect($gateway->calls)->toBe(1)
        ->and($delivery->fresh()->status)->toBe(NotificationDeliveryStatus::Sent)
        ->and($delivery->fresh()->attempts)->toBe(1);
});

it('records sms errors and marks a delivery failed after retries are exhausted', function () {
    $gateway = new class implements SmsGateway
    {
        public function send(string $to, string $message): void
        {
            throw new RuntimeException('gateway unavailable');
        }
    };
    $notification = UserNotification::factory()->create();
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'sms', 'body' => 'SMS {student_name}']);
    $delivery = NotificationDelivery::factory()->create(['user_notification_id' => $notification->id]);

    expect(fn () => (new DeliverSms($delivery->id))->handle($gateway, app(TemplateRenderer::class)))->toThrow(RuntimeException::class);
    expect($delivery->fresh()->attempts)->toBe(1)->and($delivery->fresh()->last_error)->toBe('gateway unavailable');
    (new DeliverSms($delivery->id))->failed(new RuntimeException('gateway unavailable'));
    expect($delivery->fresh()->status)->toBe(NotificationDeliveryStatus::Failed);
});

it('dispatches term submitted only after a successful submit and not for incomplete grades', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '90');
    Event::fake([TermSubmitted::class]);
    app(PeriodGradeService::class)->submit($world['classPeriod'], User::factory()->create());
    Event::assertDispatched(TermSubmitted::class);

    Event::swap(app('events'));
    $incomplete = calculatorWorld();
    Event::fake([TermSubmitted::class]);
    expect(fn () => app(PeriodGradeService::class)->submit($incomplete['classPeriod'], User::factory()->create()))
        ->toThrow(IncompleteGradesException::class);
    Event::assertNotDispatched(TermSubmitted::class);
    Event::swap(app('events'));
});

it('keeps a successful submission when its notification listener fails', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '90');
    MessageTemplate::create(['event' => 'term_posted', 'channel' => 'in_app', 'title' => '{term}', 'body' => '{student_name}']);
    Log::shouldReceive('error')->atLeast()->once();

    $listener = new SendTermNotifications;
    $listener->handle(new TermSubmitted($world['classPeriod']), new class extends NotificationService
    {
        public function __construct() {}

        public function notifyTermPosted(ClassPeriod $period): void
        {
            throw new RuntimeException('notification failure');
        }
    });

    expect($world['classPeriod']->fresh()->status)->toBe(ClassPeriodStatus::Draft);
    app(PeriodGradeService::class)->submit($world['classPeriod'], User::factory()->create());
    expect($world['classPeriod']->fresh()->status)->toBe(ClassPeriodStatus::Submitted);
});

it('runs notifications and sms to completion with the sync queue', function () {
    config(['queue.default' => 'sync']);
    $sent = [];
    app()->instance(SmsGateway::class, new class($sent) implements SmsGateway
    {
        public function __construct(public array &$sent) {}

        public function send(string $to, string $message): void
        {
            $this->sent[] = [$to, $message];
        }
    });
    $world = calculatorWorld();
    calculatorUniformScores($world, '90');
    $world['enrollment']->student->update(['contact_no' => '09171234567']);
    (new NotificationTemplateSeeder)->run();
    app(PeriodGradeService::class)->submit($world['classPeriod'], User::factory()->create());
    app(NotificationService::class)->notifyTermPosted($world['classPeriod']);

    expect(UserNotification::count())->toBe(1)
        ->and(NotificationDelivery::where('channel', 'sms')->first()->status)->toBe(NotificationDeliveryStatus::Sent);
});

it('uses the log sms gateway by default', function () {
    config(['notifications.sms.driver' => 'log']);
    app()->forgetInstance(SmsGateway::class);
    expect(app(SmsGateway::class))->toBeInstanceOf(LogSmsGateway::class);
});

it('seeds term templates idempotently with short sms copy', function () {
    $seeder = new NotificationTemplateSeeder;
    $seeder->run();
    $seeder->run();
    $sms = MessageTemplate::where('event', 'term_posted')->where('channel', 'sms')->firstOrFail();

    expect(MessageTemplate::where('event', 'term_posted')->count())->toBe(2)
        ->and(strlen($sms->body))->toBeLessThan(160);
});
