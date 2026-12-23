<?php

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

it('shows an inactive linked child with empty attendance and no other student data', function () {
    $world = calculatorWorld();
    $child = $world['enrollment']->student;
    $other = Student::factory()->create();
    $otherEnrollment = Enrollment::factory()->create([
        'student_id' => $other->id,
        'section_id' => $world['offering']->section_id,
        'semester_id' => $world['offering']->semester_id,
    ]);

    foreach ([$world['enrollment'], $otherEnrollment] as $enrollment) {
        AttendanceRecord::factory()->create([
            'enrollment_id' => $enrollment->id,
            'class_offering_id' => $world['offering']->id,
            'attended_on' => '2026-06-10',
            'status' => AttendanceStatus::Present,
        ]);
    }

    $child->update(['is_active' => false]);
    $guardian = Guardian::factory()->create();
    $guardian->students()->attach($child->id);

    $this->actingAs($guardian->user)
        ->get(route('guardian.home', ['month' => '2026-06']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guardian/home')
            ->has('students', 1)
            ->where('students.0.student_no', $child->student_no)
            ->has('students.0.attendance', 0)
            ->has('students.0.classes', 0));
});
