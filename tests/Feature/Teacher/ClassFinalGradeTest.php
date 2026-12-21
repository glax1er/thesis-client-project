<?php

use App\Enums\ClassPeriodStatus;
use App\Models\ClassPeriod;
use App\Models\GradingPeriod;
use App\Models\PeriodGrade;
use App\Models\Teacher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Grading/CalculatorWorld.php';

function finalGradeWorld(): array
{
    $world = calculatorWorld(usesTransmutation: false);
    $world['teacher'] = Teacher::factory()->create();
    $world['offering']->update(['teacher_id' => $world['teacher']->id]);
    $firstTerm = $world['classPeriod']->gradingPeriod;
    $terms = collect([$firstTerm]);
    $firstTerm->update(['name' => 'Term 1', 'sequence' => 1]);
    foreach ([2, 3] as $sequence) {
        $terms->push(GradingPeriod::factory()->create([
            'grading_scheme_id' => $world['scheme']->id,
            'name' => "Term {$sequence}",
            'sequence' => $sequence,
        ]));
    }

    $world['terms'] = $terms;
    $world['classPeriods'] = $terms->map(fn (GradingPeriod $term) => ClassPeriod::firstOrCreate([
        'class_offering_id' => $world['offering']->id,
        'grading_period_id' => $term->id,
    ], ['status' => ClassPeriodStatus::Draft]));

    return $world;
}

function finalGradePost(array $world, array $grades): void
{
    foreach ($grades as $index => $grade) {
        PeriodGrade::forceCreate([
            'class_period_id' => $world['classPeriods'][$index]->id,
            'enrollment_id' => $world['enrollment']->id,
            'total_grade' => $grade,
            'initial_grade' => $grade,
            'status_color' => 'Green',
            'status_label' => 'On Track',
            'is_posted' => true,
        ]);
        $world['classPeriods'][$index]->update(['status' => ClassPeriodStatus::Submitted]);
    }
}

it('averages all three posted term grades and rounds half up', function () {
    $world = finalGradeWorld();
    finalGradePost($world, ['75.00', '78.00', '80.00']);

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/class-summary')
            ->has('terms', 3)
            ->where('students.0.term_grades.0', '75.00')
            ->where('students.0.final_grade', 78)
            ->where('students.0.is_provisional', false));
});

it('shows a provisional average using posted terms only', function () {
    $world = finalGradeWorld();
    finalGradePost($world, ['75.00', '78.00']);

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.0.final_grade', 77)
            ->where('students.0.is_provisional', true)
            ->where('students.0.term_grades.2', null));
});

it('does not include draft term grades in the provisional average', function () {
    $world = finalGradeWorld();
    finalGradePost($world, ['75.00']);
    PeriodGrade::forceCreate([
        'class_period_id' => $world['classPeriods'][1]->id,
        'enrollment_id' => $world['enrollment']->id,
        'total_grade' => '99.00',
        'initial_grade' => '99.00',
        'is_posted' => false,
    ]);

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.0.final_grade', 75)
            ->where('students.0.is_provisional', true)
            ->where('students.0.term_grades.1', null));
});

it('shows no final number while no term has been posted', function () {
    $world = finalGradeWorld();

    $this->actingAs($world['teacher']->user)
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.0.final_grade', null)
            ->where('students.0.is_provisional', true));
});

it('keeps other teachers and other roles out of the class summary', function () {
    $world = finalGradeWorld();

    $this->actingAs(Teacher::factory()->create()->user)
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'student']))
        ->get(route('teacher.class-summary', $world['offering']))
        ->assertForbidden();
});
