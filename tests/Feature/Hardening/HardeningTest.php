<?php

use App\Models\ClassOffering;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

it('signs out a deactivated user on routes without a role', function (string $url) {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)->get($url)->assertRedirect('/login');
    $this->assertGuest();
})->with(['/notifications', '/settings/profile']);

it('limits each user to 120 changes a minute but not page views', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 120) as $attempt) {
        $this->post('/notifications/read-all')->assertRedirect();
    }

    $this->post('/notifications/read-all')->assertTooManyRequests();
    $this->get('/notifications')->assertOk();
});

it('runs on Philippine time', function () {
    expect(config('app.timezone'))->toBe('Asia/Manila');
});

it('uses the same number of queries however many subjects a student has', function () {
    $world = calculatorWorld();
    $count = function () use ($world): int {
        $enrollment = $world['enrollment']->fresh();
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(AttendanceService::class)->studentMonthSummary($enrollment, Carbon::parse('2026-06-01'));
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    $withOneSubject = $count();

    ClassOffering::factory()->count(3)->create([
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);

    expect($count())->toBe($withOneSubject);
});
