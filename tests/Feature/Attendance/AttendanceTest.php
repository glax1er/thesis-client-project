<?php

use App\Enums\AttendanceStatus;
use App\Enums\ClassPeriodStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SchemeSeeder;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

function attendanceWorld(): array
{
    $world = calculatorWorld(usesTransmutation: false);
    $teacher = Teacher::factory()->create();
    $world['offering']->update(['teacher_id' => $teacher->id]);
    $world['teacher'] = $teacher;

    return $world;
}

it('upserts attendance marks and removes a mark when status is null', function () {
    $world = attendanceWorld();
    $date = Carbon::parse('2026-06-10');
    $service = app(AttendanceService::class);

    $service->record($world['offering'], $date, [['enrollment_id' => $world['enrollment']->id, 'status' => 'present']], $world['teacher']->user);
    $service->record($world['offering'], $date, [['enrollment_id' => $world['enrollment']->id, 'status' => 'late']], $world['teacher']->user);
    expect(AttendanceRecord::count())->toBe(1)
        ->and(AttendanceRecord::first()->status)->toBe(AttendanceStatus::Late);

    $service->record($world['offering'], $date, [['enrollment_id' => $world['enrollment']->id, 'status' => null]], $world['teacher']->user);
    expect(AttendanceRecord::count())->toBe(0);
});

it('computes the monthly rate from present and late days and excludes excused days', function () {
    $world = attendanceWorld();
    $statuses = [
        AttendanceStatus::Present, AttendanceStatus::Present, AttendanceStatus::Present,
        AttendanceStatus::Present, AttendanceStatus::Present, AttendanceStatus::Present,
        AttendanceStatus::Late, AttendanceStatus::Late,
        AttendanceStatus::Absent, AttendanceStatus::Absent,
        AttendanceStatus::Excused, AttendanceStatus::Excused, AttendanceStatus::Excused,
    ];
    foreach ($statuses as $index => $status) {
        AttendanceRecord::factory()->create([
            'enrollment_id' => $world['enrollment']->id,
            'class_offering_id' => $world['offering']->id,
            'attended_on' => Carbon::parse('2026-06-01')->addDays($index),
            'status' => $status,
        ]);
    }

    $summary = app(AttendanceService::class)->monthSummary($world['offering'], Carbon::parse('2026-06-01'));

    expect($summary[0]['present'])->toBe(6)
        ->and($summary[0]['late'])->toBe(2)
        ->and($summary[0]['absent'])->toBe(2)
        ->and($summary[0]['excused'])->toBe(3)
        ->and($summary[0]['counted_days'])->toBe(10)
        ->and($summary[0]['rate'])->toBe('80.0');
});

it('returns no rate when a student has no counted attendance days', function () {
    $world = attendanceWorld();
    AttendanceRecord::factory()->create([
        'enrollment_id' => $world['enrollment']->id,
        'class_offering_id' => $world['offering']->id,
        'attended_on' => '2026-06-01',
        'status' => AttendanceStatus::Excused,
    ]);

    $summary = app(AttendanceService::class)->monthSummary($world['offering'], Carbon::parse('2026-06-01'));

    expect($summary[0]['counted_days'])->toBe(0)->and($summary[0]['rate'])->toBeNull();
});

it('returns roster students with their mark and excludes inactive students', function () {
    $world = attendanceWorld();
    $inactive = Student::factory()->inactive()->create();
    $inactiveEnrollment = Enrollment::factory()->create([
        'student_id' => $inactive->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);
    AttendanceRecord::factory()->create([
        'enrollment_id' => $world['enrollment']->id,
        'class_offering_id' => $world['offering']->id,
        'attended_on' => '2026-06-10',
        'status' => AttendanceStatus::Present,
    ]);

    $roster = app(AttendanceService::class)->roster($world['offering'], Carbon::parse('2026-06-10'));

    expect($roster)->toHaveCount(1)
        ->and($roster[0]['enrollment_id'])->toBe($world['enrollment']->id)
        ->and($roster[0]['status'])->toBe(AttendanceStatus::Present->value)
        ->and($inactiveEnrollment->exists)->toBeTrue();
});

it('refuses future attendance dates', function () {
    $world = attendanceWorld();

    $this->actingAs($world['teacher']->user)
        ->from('/teacher')
        ->post(route('teacher.attendance.store', $world['offering']), [
            'date' => today()->addDay()->toDateString(),
            'rows' => [],
        ])
        ->assertSessionHasErrors('date');
});

it('forbids other teachers, students, guardians, and admins from teacher attendance routes', function () {
    $world = attendanceWorld();
    $otherTeacher = Teacher::factory()->create();

    $this->actingAs($otherTeacher->user)->get(route('teacher.attendance.show', $world['offering']))->assertForbidden();
    $this->actingAs(Student::factory()->create()->user)->get(route('teacher.attendance.show', $world['offering']))->assertForbidden();
    $this->actingAs(Guardian::factory()->create()->user)->get(route('teacher.attendance.show', $world['offering']))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('teacher.attendance.show', $world['offering']))->assertForbidden();
});

it('rejects other-class and inactive enrollments on attendance writes', function () {
    $world = attendanceWorld();
    $other = attendanceWorld();
    $inactive = Student::factory()->inactive()->create();
    $inactiveEnrollment = Enrollment::factory()->create([
        'student_id' => $inactive->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
        'status' => EnrollmentStatus::Enrolled,
    ]);

    $this->actingAs($world['teacher']->user)->from('/teacher')->post(route('teacher.attendance.store', $world['offering']), [
        'date' => today()->toDateString(),
        'rows' => [
            ['enrollment_id' => $other['enrollment']->id, 'status' => 'present'],
            ['enrollment_id' => $inactiveEnrollment->id, 'status' => 'absent'],
        ],
    ])->assertSessionHasErrors(['rows.0.enrollment_id', 'rows.1.enrollment_id']);
});

it('shows only the signed-in student attendance and supports empty months', function () {
    $world = attendanceWorld();
    $otherStudent = Student::factory()->create();
    Enrollment::factory()->create([
        'student_id' => $otherStudent->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);
    AttendanceRecord::factory()->create([
        'enrollment_id' => $world['enrollment']->id,
        'class_offering_id' => $world['offering']->id,
        'attended_on' => '2026-06-10',
        'status' => AttendanceStatus::Present,
    ]);

    $this->actingAs($world['enrollment']->student->user)
        ->get(route('student.home', ['month' => '2026-06']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/home')
            ->where('month', '2026-06')
            ->has('attendance', 1)
            ->where('attendance.0.present', 1)
            ->where('attendance.0.rate', '100.0')
            ->missing('attendance.1'));

    $this->actingAs($otherStudent->user)
        ->get(route('student.home', ['month' => '2026-05']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('month', '2026-05')
            ->has('attendance', 1)
            ->where('attendance.0.counted_days', 0)
            ->where('attendance.0.rate', null));
});

it('shows guardian attendance for linked children only', function () {
    $world = attendanceWorld();
    $linked = $world['enrollment']->student;
    $other = Student::factory()->create();
    $otherEnrollment = Enrollment::factory()->create([
        'student_id' => $other->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);
    AttendanceRecord::factory()->create([
        'enrollment_id' => $world['enrollment']->id,
        'class_offering_id' => $world['offering']->id,
        'attended_on' => '2026-06-10',
        'status' => AttendanceStatus::Late,
    ]);
    AttendanceRecord::factory()->create([
        'enrollment_id' => $otherEnrollment->id,
        'class_offering_id' => $world['offering']->id,
        'attended_on' => '2026-06-10',
        'status' => AttendanceStatus::Absent,
    ]);
    $guardian = Guardian::factory()->create();
    $guardian->students()->attach($linked->id);

    $this->actingAs($guardian->user)
        ->get(route('guardian.home', ['month' => '2026-06']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guardian/home')
            ->has('students', 1)
            ->where('students.0.student_no', $linked->student_no)
            ->has('students.0.attendance', 1)
            ->where('students.0.attendance.0.late', 1)
            ->missing('students.1'));
});

it('shows the attendance page and monthly class summary to the owning teacher', function () {
    $world = attendanceWorld();

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.attendance.show', $world['offering']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('teacher/attendance')->has('students', 1));

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.attendance.summary', ['classOffering' => $world['offering']->id, 'month' => '2026-06']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('teacher/attendance-summary')->has('students', 1));
});

it('seeds ten school days of attendance idempotently', function () {
    app(SchemeSeeder::class)->run();
    app(DemoSeeder::class)->run();
    $count = AttendanceRecord::count();
    app(DemoSeeder::class)->run();

    expect($count)->toBeGreaterThanOrEqual(80)
        ->and(AttendanceRecord::count())->toBe($count);
});

it('keeps a stored remark when a status change does not send one', function () {
    $world = attendanceWorld();
    $date = Carbon::parse('2026-06-10');
    $service = app(AttendanceService::class);
    $row = ['enrollment_id' => $world['enrollment']->id];

    $service->record($world['offering'], $date, [$row + ['status' => 'absent', 'remarks' => 'Clinic']], $world['teacher']->user);
    $service->record($world['offering'], $date, [$row + ['status' => 'excused']], $world['teacher']->user);

    expect(AttendanceRecord::first()->remarks)->toBe('Clinic');
});

it('still lists a deactivated linked child for the guardian, without attendance', function () {
    $world = attendanceWorld();
    $child = $world['enrollment']->student;
    $child->update(['is_active' => false]);
    $guardian = Guardian::factory()->create();
    $guardian->students()->attach($child->id);

    $this->actingAs($guardian->user)
        ->get(route('guardian.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students', 1)
            ->has('students.0.attendance', 0));
});

it('forbids another teacher from saving or summarizing attendance', function () {
    $world = attendanceWorld();
    $other = Teacher::factory()->create();

    $this->actingAs($other->user)
        ->post(route('teacher.attendance.store', $world['offering']), ['date' => today()->toDateString(), 'rows' => []])
        ->assertForbidden();
    $this->actingAs($other->user)->get(route('teacher.attendance.summary', $world['offering']))->assertForbidden();
});
