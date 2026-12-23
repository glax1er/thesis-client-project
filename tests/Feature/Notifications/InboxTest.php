<?php

use App\Models\Guardian;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserNotification;
use Inertia\Testing\AssertableInertia as Assert;

it('lets each role open its own inbox', function (Closure $makeUser) {
    $user = $makeUser();
    UserNotification::factory()->create(['user_id' => $user->id, 'title' => 'Mine']);
    UserNotification::factory()->create(['title' => 'Not mine']);

    $this->actingAs($user)
        ->get('/notifications')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 1)
            ->where('notifications.data.0.title', 'Mine')
            ->where('unread_notifications', 1));
})->with([
    'student' => [fn () => Student::factory()->create()->user],
    'guardian' => [fn () => Guardian::factory()->create()->user],
    'teacher' => [fn () => Teacher::factory()->create()->user],
    'admin' => [fn () => User::factory()->create(['role' => 'admin'])],
]);

it('redirects guests to login', function () {
    $notification = UserNotification::factory()->create();

    $this->get('/notifications')->assertRedirect(route('login'));
    $this->patch("/notifications/{$notification->id}/read")->assertRedirect(route('login'));
    $this->post('/notifications/read-all')->assertRedirect(route('login'));
});

it('paginates fifteen per page, newest first', function () {
    $user = User::factory()->create();

    foreach (range(1, 16) as $number) {
        UserNotification::factory()->create([
            'user_id' => $user->id,
            'title' => "Notice {$number}",
            'created_at' => now()->subMinutes(100 - $number),
        ]);
    }

    $this->actingAs($user)->get('/notifications')->assertInertia(fn (Assert $page) => $page
        ->has('notifications.data', 15)
        ->where('notifications.total', 16)
        ->where('notifications.data.0.title', 'Notice 16'));

    $this->actingAs($user)->get('/notifications?page=2')->assertInertia(fn (Assert $page) => $page
        ->has('notifications.data', 1)
        ->where('notifications.data.0.title', 'Notice 1'));
});

it('marks one notification read and updates the unread count', function () {
    $user = User::factory()->create();
    $first = UserNotification::factory()->create(['user_id' => $user->id]);
    UserNotification::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->patch("/notifications/{$first->id}/read")->assertRedirect();

    expect($first->fresh()->read_at)->not->toBeNull();
    $this->actingAs($user)->get('/notifications')
        ->assertInertia(fn (Assert $page) => $page->where('unread_notifications', 1));
});

it('forbids marking another user\'s notification', function () {
    $notification = UserNotification::factory()->create();

    $this->actingAs(User::factory()->create())
        ->patch("/notifications/{$notification->id}/read")
        ->assertForbidden();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('marks only the signed-in user\'s notifications when reading all', function () {
    $user = User::factory()->create();
    UserNotification::factory()->count(2)->create(['user_id' => $user->id]);
    $other = UserNotification::factory()->create();

    $this->actingAs($user)->post('/notifications/read-all')->assertRedirect();

    expect($user->userNotifications()->whereNull('read_at')->count())->toBe(0)
        ->and($other->fresh()->read_at)->toBeNull();
});
