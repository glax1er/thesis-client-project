<?php

use App\Enums\ClassPeriodStatus;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\Guardian;
use App\Models\PeriodGrade;
use App\Models\Student;
use App\Models\Teacher;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

function portalGrade(ClassPeriod $period, Enrollment $enrollment, string $grade): PeriodGrade
{
    $period->update(['status' => ClassPeriodStatus::Approved, 'approved_at' => now()]);

    return PeriodGrade::create([
        'class_period_id' => $period->id,
        'enrollment_id' => $enrollment->id,
        'total_grade' => $grade,
        'initial_grade' => $grade,
        'status_color' => 'Green',
        'status_label' => 'On Track',
        'is_posted' => true,
        'posted_at' => now(),
    ]);
}

it('shows a student only their own approved term grades', function () {
    $world = calculatorWorld(usesTransmutation: false);
    portalGrade($world['classPeriod'], $world['enrollment'], '87.00');

    $otherStudent = Student::factory()->create();
    $otherEnrollment = Enrollment::factory()->create([
        'student_id' => $otherStudent->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);
    PeriodGrade::create([
        'class_period_id' => $world['classPeriod']->id,
        'enrollment_id' => $otherEnrollment->id,
        'total_grade' => '55.00',
        'initial_grade' => '55.00',
        'status_color' => 'Red',
        'status_label' => 'At Risk',
        'is_posted' => true,
    ]);
    $draftPeriod = ClassPeriod::create([
        'class_offering_id' => $world['offering']->id,
        'grading_period_id' => GradingPeriod::factory()->create(['grading_scheme_id' => $world['scheme']->id])->id,
        'status' => ClassPeriodStatus::Submitted,
    ]);
    PeriodGrade::create([
        'class_period_id' => $draftPeriod->id,
        'enrollment_id' => $world['enrollment']->id,
        'total_grade' => '70.00',
        'initial_grade' => '70.00',
        'is_posted' => true,
    ]);

    $this->actingAs($world['enrollment']->student->user)
        ->get(route('student.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/home')
            ->where('student.student_no', $world['enrollment']->student->student_no)
            ->has('classes', 1)
            ->where('classes.0.terms.0.grade', '87.00')
            ->missing('finalGrade'));
});

it('shows guardians approved grades for linked students only', function () {
    $world = calculatorWorld(usesTransmutation: false);
    portalGrade($world['classPeriod'], $world['enrollment'], '82.00');
    $linked = $world['enrollment']->student;
    $unlinked = Student::factory()->create();
    $unlinkedEnrollment = Enrollment::factory()->create([
        'student_id' => $unlinked->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);
    PeriodGrade::create([
        'class_period_id' => $world['classPeriod']->id,
        'enrollment_id' => $unlinkedEnrollment->id,
        'total_grade' => '44.00',
        'initial_grade' => '44.00',
        'status_color' => 'Red',
        'status_label' => 'At Risk',
        'is_posted' => true,
    ]);
    $guardian = Guardian::factory()->create();
    $guardian->students()->attach($linked->id, ['relationship' => 'Guardian']);

    $this->actingAs($guardian->user)
        ->get(route('guardian.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guardian/home')
            ->has('students', 1)
            ->where('students.0.student_no', $linked->student_no)
            ->where('students.0.classes.0.terms.0.grade', '82.00')
            ->missing('students.1'));
});

it('shows an empty state for a guardian with no linked students', function () {
    $guardian = Guardian::factory()->create();

    $this->actingAs($guardian->user)
        ->get(route('guardian.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guardian/home')
            ->has('students', 0));
});

it('blocks other roles from the student and guardian portals', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)->get(route('student.home'))->assertForbidden();
    $this->actingAs($teacher->user)->get(route('guardian.home'))->assertForbidden();
});
