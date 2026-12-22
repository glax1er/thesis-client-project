<?php

use App\Contracts\SmsGateway;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\DeliverSms;
use App\Models\Guardian;
use App\Models\MessageTemplate;
use App\Models\NotificationDelivery;
use App\Models\UserNotification;
use App\Services\Notifications\WeekWarningService;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

beforeEach(function () {
    config(['notifications.week_warning.day_offset' => 28]);
    config(['notifications.week_warning.percent_threshold' => 75]);
    config(['notifications.week_warning.min_counted_items' => 2]);
    (new NotificationTemplateSeeder)->run();
});

it('warns below-threshold students after day 28 when enough items are counted', function () {
    Queue::fake();
    $world = calculatorWorld();
    $world['offering']->semester->update(['start_date' => today()->subDays(28), 'end_date' => today()->addMonths(3), 'is_current' => true]);
    calculatorScore($world, 'WW', '50');
    calculatorScore($world, 'PT', '50');
    $world['enrollment']->student->update(['contact_no' => '09179998888']);
    $guardian = Guardian::factory()->create(['contact_no' => '09171234567']);
    $world['enrollment']->student->guardians()->attach($guardian->id);

    $count = app(WeekWarningService::class)->sendDueWarnings();

    expect($count)->toBe(1)
        ->and(UserNotification::where('type', 'week_warning')->count())->toBe(2)
        ->and(NotificationDelivery::where('channel', NotificationChannel::Sms)->where('status', NotificationDeliveryStatus::Pending)->count())->toBe(2);
    Queue::assertPushed(DeliverSms::class, 2);
});

it('does not warn before day 28 or when the initial percentage reaches the threshold', function () {
    $early = calculatorWorld();
    $early['offering']->semester->update(['start_date' => today()->subDays(27), 'is_current' => true]);
    calculatorScore($early, 'WW', '20');
    calculatorScore($early, 'PT', '20');
    $onTrack = calculatorWorld();
    $onTrack['offering']->semester->update(['start_date' => today()->subDays(28), 'is_current' => true]);
    calculatorScore($onTrack, 'WW', '75');
    calculatorScore($onTrack, 'PT', '75');

    expect(app(WeekWarningService::class)->sendDueWarnings())->toBe(0)
        ->and(UserNotification::where('type', 'week_warning')->count())->toBe(0);
});

it('requires the configured minimum number of counted assessment items', function () {
    $world = calculatorWorld();
    $world['offering']->semester->update(['start_date' => today()->subDays(40), 'end_date' => today()->addMonths(3), 'is_current' => true]);
    calculatorScore($world, 'WW', '30');

    expect(app(WeekWarningService::class)->sendDueWarnings())->toBe(0)
        ->and(UserNotification::where('type', 'week_warning')->count())->toBe(0);
});

it('creates only one warning per recipient and subject term when run repeatedly', function () {
    $world = calculatorWorld();
    $world['offering']->semester->update(['start_date' => today()->subDays(30), 'end_date' => today()->addMonths(3), 'is_current' => true]);
    calculatorScore($world, 'WW', '40');
    calculatorScore($world, 'PT', '40');

    $service = app(WeekWarningService::class);
    $service->sendDueWarnings();
    $service->sendDueWarnings();

    expect(UserNotification::where('type', 'week_warning')->count())->toBe(1)
        ->and(NotificationDelivery::where('channel', NotificationChannel::InApp)->count())->toBe(1);
});

it('creates a skipped sms delivery when the student and guardian have no valid number', function () {
    $world = calculatorWorld();
    $world['offering']->semester->update(['start_date' => today()->subDays(28), 'end_date' => today()->addMonths(3), 'is_current' => true]);
    $world['enrollment']->student->update(['contact_no' => 'invalid']);
    calculatorScore($world, 'WW', '40');
    calculatorScore($world, 'PT', '40');
    (new NotificationTemplateSeeder)->run();
    MessageTemplate::where('event', 'week_warning')->where('channel', 'sms')->update(['is_active' => true]);

    app(WeekWarningService::class)->sendDueWarnings();

    expect(NotificationDelivery::where('channel', NotificationChannel::Sms)->first()->status)->toBe(NotificationDeliveryStatus::Skipped)
        ->and(NotificationDelivery::where('channel', NotificationChannel::Sms)->first()->last_error)->toBe('no valid mobile number');
});

it('renders and sends a week-warning sms through the configured gateway', function () {
    config(['queue.default' => 'sync']);
    $messages = [];
    app()->instance(SmsGateway::class, new class($messages) implements SmsGateway
    {
        public function __construct(public array &$messages) {}

        public function send(string $to, string $message): void
        {
            $this->messages[] = [$to, $message];
        }
    });
    $world = calculatorWorld();
    $world['offering']->semester->update(['start_date' => today()->subDays(28), 'end_date' => today()->addMonths(3), 'is_current' => true]);
    $world['enrollment']->student->update(['contact_no' => '09171234567']);
    calculatorScore($world, 'WW', '40');
    calculatorScore($world, 'PT', '40');

    app(WeekWarningService::class)->sendDueWarnings();

    expect(NotificationDelivery::where('channel', NotificationChannel::Sms)->first()->status)->toBe(NotificationDeliveryStatus::Sent);
});

it('exposes the week-warning command for the daily scheduler', function () {
    $this->artisan('notifications:week-warning')
        ->expectsOutput('Processed 0 student subject warning(s).')
        ->assertSuccessful();
});
