<?php

use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

function auditAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

it('records who created, changed and removed an attendance mark', function () {
    $world = calculatorWorld();
    $admin = auditAdmin();
    $this->actingAs($admin);
    $mark = fn (?string $status) => app(AttendanceService::class)->record(
        $world['offering'],
        Carbon::parse('2026-06-10'),
        [['enrollment_id' => $world['enrollment']->id, 'status' => $status]],
        $admin,
    );

    $mark('present');
    $mark('late');
    $mark(null);

    $logs = AuditLog::query()->where('auditable_type', 'AttendanceRecord')->orderBy('id')->get();

    expect($logs->pluck('event')->all())->toBe(['created', 'updated', 'deleted'])
        ->and($logs[1]->old_values['status'])->toBe('present')
        ->and($logs[1]->new_values['status'])->toBe('late')
        ->and($logs->pluck('user_id')->unique()->all())->toBe([$admin->id]);
});

it('never stores a password or its hash', function () {
    $user = User::factory()->create();
    $this->actingAs(auditAdmin());

    $user->update(['password' => 'a-new-secret-password']);

    $log = AuditLog::query()->where('auditable_type', 'User')->where('event', 'updated')->firstOrFail();

    expect($log->new_values)->toBe(['password' => '[changed]'])
        ->and($log->old_values)->toBe(['password' => '[changed]']);
});

it('records nothing when nobody is signed in', function () {
    User::factory()->create()->update(['name' => 'Changed']);

    expect(AuditLog::count())->toBe(0);
});

it('records linking and unlinking a guardian and student', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();
    $this->actingAs(auditAdmin());

    $this->post("/admin/guardians/{$guardian->id}/students", ['student_id' => $student->id]);
    $this->delete("/admin/guardians/{$guardian->id}/students/{$student->id}");

    expect(AuditLog::query()->where('auditable_type', 'Guardian')->orderBy('id')->pluck('event')->all())
        ->toBe(['linked', 'unlinked']);
});

it('lets only an admin read the log', function () {
    // Create every account before signing in, so only the entry under test is logged.
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $admin = auditAdmin();

    $this->actingAs($teacher)->get('/admin/audit-log')->assertForbidden();
    $this->actingAs($student)->get('/admin/audit-log')->assertForbidden();
    $this->actingAs($admin);
    User::factory()->create();

    $this->get('/admin/audit-log?event=created&type=User')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/audit-log/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.user', $admin->name));
});
