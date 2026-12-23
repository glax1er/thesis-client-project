<?php

use App\Jobs\DeliverSms;
use App\Models\MessageTemplate;
use App\Models\NotificationDelivery;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

function notificationAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

it('forbids non-admins from opening or changing anything', function (Closure $makeUser) {
    $this->seed(NotificationTemplateSeeder::class);
    $template = MessageTemplate::query()->firstOrFail();
    $delivery = NotificationDelivery::factory()->create(['status' => 'failed']);
    $this->actingAs($makeUser());

    $this->get('/admin/message-templates')->assertForbidden();
    $this->get("/admin/message-templates/{$template->id}/edit")->assertForbidden();
    $this->patch("/admin/message-templates/{$template->id}", [])->assertForbidden();
    $this->post("/admin/message-templates/{$template->id}/preview", [])->assertForbidden();
    $this->get('/admin/notification-deliveries')->assertForbidden();
    $this->post("/admin/notification-deliveries/{$delivery->id}/retry")->assertForbidden();
})->with([
    'student' => [fn () => Student::factory()->create()->user],
    'teacher' => [fn () => User::factory()->create(['role' => 'teacher'])],
    'guardian' => [fn () => User::factory()->create(['role' => 'guardian'])],
]);

it('lists the four seeded templates', function () {
    $this->seed(NotificationTemplateSeeder::class);

    $this->actingAs(notificationAdmin())->get('/admin/message-templates')
        ->assertInertia(fn (Assert $page) => $page->component('admin/message-templates/index')->has('templates', 4));
});

it('rejects an unknown placeholder and an empty body', function () {
    $this->seed(NotificationTemplateSeeder::class);
    $template = MessageTemplate::query()->where('channel', 'in_app')->firstOrFail();
    $original = $template->body;
    $url = "/admin/message-templates/{$template->id}";

    $this->actingAs(notificationAdmin())
        ->patch($url, ['title' => 'Title', 'body' => 'Hi {password}', 'is_active' => true])
        ->assertSessionHasErrors('body');
    $this->actingAs(notificationAdmin())
        ->patch($url, ['title' => 'Title', 'body' => '', 'is_active' => true])
        ->assertSessionHasErrors('body');

    expect($template->fresh()->body)->toBe($original);
});

it('limits sms bodies to 320 characters and saves a valid template', function () {
    $this->seed(NotificationTemplateSeeder::class);
    $template = MessageTemplate::query()->where('channel', 'sms')->firstOrFail();
    $url = "/admin/message-templates/{$template->id}";

    $this->actingAs(notificationAdmin())
        ->patch($url, ['body' => str_repeat('a', 321), 'is_active' => true])
        ->assertSessionHasErrors('body');
    $this->actingAs(notificationAdmin())
        ->patch($url, ['body' => str_repeat('a', 320), 'is_active' => false])
        ->assertSessionHasNoErrors();

    expect($template->fresh()->body)->toBe(str_repeat('a', 320))
        ->and($template->fresh()->is_active)->toBeFalse();
});

it('renders a preview with sample data', function () {
    $this->seed(NotificationTemplateSeeder::class);
    $template = MessageTemplate::query()->firstOrFail();

    $this->actingAs(notificationAdmin())
        ->postJson("/admin/message-templates/{$template->id}/preview", ['title' => '{subject}', 'body' => 'Hi {student_name}'])
        ->assertOk()
        ->assertExactJson(['title' => 'General Mathematics', 'body' => 'Hi Ana Cruz']);
});

it('filters the delivery log and masks phone numbers', function () {
    NotificationDelivery::factory()->create(['status' => 'failed', 'last_error' => 'Rejected +639171234567']);
    NotificationDelivery::factory()->create(['status' => 'sent']);
    NotificationDelivery::factory()->create(['channel' => 'in_app', 'status' => 'sent', 'destination' => null]);

    $this->actingAs(notificationAdmin())
        ->get('/admin/notification-deliveries?status=failed&channel=sms')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/notification-deliveries/index')
            ->has('deliveries.data', 1)
            ->where('deliveries.data.0.destination', '*********4567')
            ->where('deliveries.data.0.last_error', 'Rejected *********4567'));

    $this->actingAs(notificationAdmin())
        ->get('/admin/notification-deliveries?channel=in_app')
        ->assertInertia(fn (Assert $page) => $page->has('deliveries.data', 1));
});

it('retries a failed delivery and dispatches the sms job', function () {
    Queue::fake();
    $delivery = NotificationDelivery::factory()->create(['status' => 'failed', 'last_error' => 'down']);

    $this->actingAs(notificationAdmin())
        ->post("/admin/notification-deliveries/{$delivery->id}/retry")
        ->assertSessionHasNoErrors();

    expect($delivery->fresh()->status->value)->toBe('pending')
        ->and($delivery->fresh()->last_error)->toBeNull();
    Queue::assertPushed(DeliverSms::class, fn (DeliverSms $job) => $job->deliveryId === $delivery->id);
});

it('refuses to retry a delivery that has not failed', function (string $status) {
    Queue::fake();
    $delivery = NotificationDelivery::factory()->create(['status' => $status]);

    $this->actingAs(notificationAdmin())
        ->post("/admin/notification-deliveries/{$delivery->id}/retry")
        ->assertSessionHasErrors('delivery');

    expect($delivery->fresh()->status->value)->toBe($status);
    Queue::assertNothingPushed();
})->with(['sent', 'pending', 'skipped']);

it('has no delete routes for templates or deliveries', function () {
    $deletes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains($route->uri(), 'message-templates') || str_contains($route->uri(), 'notification-deliveries'))
        ->filter(fn ($route) => in_array('DELETE', $route->methods(), true));

    expect($deletes)->toBeEmpty();
});
