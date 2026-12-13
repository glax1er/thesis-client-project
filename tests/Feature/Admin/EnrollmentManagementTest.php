<?php

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function enrollmentAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function enrollmentPayload(array $overrides = []): array
{
    if (! isset($overrides['student_id'])) {
        $overrides['student_id'] = Student::factory()->create()->id;
    }
    if (! isset($overrides['section_id'])) {
        $overrides['section_id'] = Section::factory()->create()->id;
    }
    if (! isset($overrides['semester_id'])) {
        $overrides['semester_id'] = Semester::factory()->create()->id;
    }

    return $overrides;
}

it('sends guests to login for enrollments', function () {
    $this->get(route('admin.enrollments.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every enrollment action', function (UserRole $role) {
    $enrollment = Enrollment::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.enrollments.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.enrollments.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.enrollments.store'), enrollmentPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.enrollments.edit', $enrollment))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.enrollments.update', $enrollment), [
        'student_id' => $enrollment->student_id,
        'section_id' => $enrollment->section_id,
        'semester_id' => $enrollment->semester_id,
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists enrollments with student, section and semester, 15 per page', function () {
    $admin = enrollmentAdmin();
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    $semester = Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester']);
    $section = Section::factory()->create(['code' => 'RIZAL-7']);
    $student = Student::factory()->create(['student_no' => 'S4001', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'section_id' => $section->id,
        'semester_id' => $semester->id,
    ]);
    Enrollment::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.enrollments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/enrollments/index')
            ->has('enrollments.data', 15)
            ->where('enrollments.per_page', 15)
            ->where('enrollments.total', 16)
            ->where('enrollments.last_page', 2)
        );

    $this->actingAs($admin)
        ->get(route('admin.enrollments.index', ['search' => 'S4001']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('enrollments.data', 1)
            ->where('enrollments.data.0.student.student_no', 'S4001')
            ->where('enrollments.data.0.student.first_name', 'Juan')
            ->where('enrollments.data.0.section.code', 'RIZAL-7')
            ->where('enrollments.data.0.semester.school_year_name', '2026-2027')
            ->where('enrollments.data.0.status', 'enrolled')
        );
});

it('searches enrollments by student number, student name, section or semester', function () {
    $admin = enrollmentAdmin();
    $student = Student::factory()->create(['student_no' => 'S4001', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    $section = Section::factory()->create(['code' => 'RIZAL-7']);
    $semester = Semester::factory()->create(['name' => 'First Semester']);
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'section_id' => $section->id,
        'semester_id' => $semester->id,
    ]);
    Enrollment::factory()->create([
        'student_id' => Student::factory()->create([
            'student_no' => 'S9999', 'first_name' => 'Zzz', 'last_name' => 'Unrelated',
        ])->id,
        'section_id' => Section::factory()->create(['code' => 'OTHER-1'])->id,
        'semester_id' => Semester::factory()->create(['name' => 'Intersession Unique'])->id,
    ]);

    foreach (['S4001', 'Dela Cruz', 'RIZAL', 'First Semester'] as $term) {
        $this->actingAs($admin)
            ->get(route('admin.enrollments.index', ['search' => $term]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('enrollments.data', 1)
                ->where('enrollments.data.0.student_id', $student->id)
            );
    }
});

it('shows the enrollment create page with student, section and semester options', function () {
    Student::factory()->create(['student_no' => 'S4001']);

    $this->actingAs(enrollmentAdmin())
        ->get(route('admin.enrollments.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/enrollments/create')
            ->has('students', 1)
            ->where('students.0.student_no', 'S4001')
            ->has('sections')
            ->has('semesters')
        );
});

it('enrolls a student as enrolled', function () {
    $payload = enrollmentPayload();

    $this->actingAs(enrollmentAdmin())
        ->post(route('admin.enrollments.store'), $payload)
        ->assertRedirect(route('admin.enrollments.index'));

    $enrollment = Enrollment::firstOrFail();

    expect($enrollment->student_id)->toBe($payload['student_id'])
        ->and($enrollment->section_id)->toBe($payload['section_id'])
        ->and($enrollment->semester_id)->toBe($payload['semester_id'])
        ->and($enrollment->status)->toBe(EnrollmentStatus::Enrolled);
});

it('rejects enrolling the same student twice in one semester, even in another section', function () {
    $student = Student::factory()->create();
    $semester = Semester::factory()->create();
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
    ]);

    $this->actingAs(enrollmentAdmin())
        ->from(route('admin.enrollments.create'))
        ->post(route('admin.enrollments.store'), enrollmentPayload([
            'student_id' => $student->id,
            'semester_id' => $semester->id,
            'section_id' => Section::factory()->create()->id,
        ]))
        ->assertSessionHasErrors('student_id');
});

it('rejects nonexistent student, section or semester', function () {
    $this->actingAs(enrollmentAdmin())
        ->from(route('admin.enrollments.create'))
        ->post(route('admin.enrollments.store'), enrollmentPayload(['student_id' => 999999]))
        ->assertSessionHasErrors('student_id');

    $this->actingAs(enrollmentAdmin())
        ->from(route('admin.enrollments.create'))
        ->post(route('admin.enrollments.store'), enrollmentPayload(['section_id' => 999999]))
        ->assertSessionHasErrors('section_id');

    $this->actingAs(enrollmentAdmin())
        ->from(route('admin.enrollments.create'))
        ->post(route('admin.enrollments.store'), enrollmentPayload(['semester_id' => 999999]))
        ->assertSessionHasErrors('semester_id');
});

it('shows the enrollment edit page with the enrollment and options', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs(enrollmentAdmin())
        ->get(route('admin.enrollments.edit', $enrollment))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/enrollments/edit')
            ->where('enrollment.id', $enrollment->id)
            ->where('enrollment.student_id', $enrollment->student_id)
            ->has('students')
            ->has('sections')
            ->has('semesters')
            ->missing('enrollments')
        );
});

it('moves an enrollment to another section and ignores any submitted status', function () {
    $enrollment = Enrollment::factory()->create();
    $newSection = Section::factory()->create(['code' => 'MABINI-8']);

    $this->actingAs(enrollmentAdmin())
        ->patch(route('admin.enrollments.update', $enrollment), [
            'student_id' => $enrollment->student_id,
            'section_id' => $newSection->id,
            'semester_id' => $enrollment->semester_id,
            // Must be ignored: only 'enrolled' exists as a status.
            'status' => 'dropped',
        ])
        ->assertRedirect(route('admin.enrollments.index'));

    expect($enrollment->fresh()->section_id)->toBe($newSection->id)
        ->and($enrollment->fresh()->status)->toBe(EnrollmentStatus::Enrolled);
});

it('rejects updating an enrollment into a semester the student is already enrolled in', function () {
    $student = Student::factory()->create();
    $targetSemester = Semester::factory()->create();
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $targetSemester->id,
    ]);
    $enrollment = Enrollment::factory()->create(['student_id' => $student->id]);

    $this->actingAs(enrollmentAdmin())
        ->from(route('admin.enrollments.edit', $enrollment))
        ->patch(route('admin.enrollments.update', $enrollment), [
            'student_id' => $student->id,
            'section_id' => $enrollment->section_id,
            'semester_id' => $targetSemester->id,
        ])
        ->assertSessionHasErrors('student_id');
});
