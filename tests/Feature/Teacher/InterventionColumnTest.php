<?php

use App\Enums\ClassPeriodStatus;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\InterventionType;
use App\Models\PeriodGrade;
use App\Models\StatusRule;
use App\Models\StudentIntervention;
use App\Models\Teacher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../../Helpers/worksheet.php';

function interventionSetup(ClassPeriodStatus $status = ClassPeriodStatus::Draft): array
{
    $s = worksheetSetup();
    $s['period'] = ClassPeriod::create([
        'class_offering_id' => $s['offering']->id,
        'grading_period_id' => $s['term']->id,
        'status' => $status,
    ]);
    $s['enrollment'] = Enrollment::factory()->create([
        'section_id' => $s['offering']->section_id,
        'semester_id' => $s['offering']->semester_id,
    ]);
    $s['grade'] = PeriodGrade::create([
        'class_period_id' => $s['period']->id,
        'enrollment_id' => $s['enrollment']->id,
        'initial_grade' => '90.00',
        'total_grade' => '90.00',
        'status_color' => 'Green',
        'status_label' => 'On Track',
        'breakdown' => [],
    ]);
    $s['suggested'] = InterventionType::create(['name' => 'Weekly check-in', 'is_active' => true]);
    $s['other'] = InterventionType::create(['name' => 'Study group', 'is_active' => true]);
    $s['greenRule'] = StatusRule::create([
        'grading_scheme_id' => $s['scheme']->id,
        'color' => 'Green',
        'label' => 'On Track',
        'min_score' => 85,
    ]);
    $s['greenRule']->interventionTypes()->attach($s['suggested']->id);
    StatusRule::create(['grading_scheme_id' => $s['scheme']->id, 'color' => 'Yellow', 'label' => 'Watch', 'min_score' => 75]);
    StatusRule::create(['grading_scheme_id' => $s['scheme']->id, 'color' => 'Red', 'label' => 'Support', 'min_score' => 0]);

    return $s;
}

function interventionSaveUrl(array $s): string
{
    return route('teacher.worksheet.interventions.store', [$s['offering'], $s['term']]);
}

it('shows suggested and selected actions in the worksheet intervention column', function () {
    $s = interventionSetup();
    StudentIntervention::create([
        'period_grade_id' => $s['grade']->id,
        'intervention_type_id' => $s['suggested']->id,
        'remarks' => 'Continue current plan.',
    ]);

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where("interventions.{$s['enrollment']->id}.period_grade_id", $s['grade']->id)
            ->where("interventions.{$s['enrollment']->id}.suggestions.0.id", $s['suggested']->id)
            ->where("interventions.{$s['enrollment']->id}.selected.0.remarks", 'Continue current plan.'));
});

it('saves selected suggested actions and remarks while submitted, until approval', function () {
    $s = interventionSetup(ClassPeriodStatus::Submitted);
    $this->actingAs($s['teacher']->user)->post(interventionSaveUrl($s), [
        'period_grade_id' => $s['grade']->id,
        'items' => [['intervention_type_id' => $s['suggested']->id, 'remarks' => 'Meet next Friday.']],
    ])->assertRedirect();

    expect(StudentIntervention::where('period_grade_id', $s['grade']->id)->firstOrFail()->remarks)->toBe('Meet next Friday.')
        ->and(StudentIntervention::where('period_grade_id', $s['grade']->id)->firstOrFail()->recorded_by)->toBe($s['teacher']->user->id);

    $this->actingAs($s['teacher']->user)->post(interventionSaveUrl($s), [
        'period_grade_id' => $s['grade']->id,
        'items' => [],
    ])->assertRedirect();
    expect(StudentIntervention::where('period_grade_id', $s['grade']->id)->count())->toBe(0);

    $this->actingAs($s['teacher']->user)->post(interventionSaveUrl($s), [
        'period_grade_id' => $s['grade']->id,
        'items' => [['intervention_type_id' => $s['suggested']->id, 'remarks' => 'Final plan.']],
    ])->assertRedirect();

    $s['period']->update(['status' => ClassPeriodStatus::Approved]);
    $this->actingAs($s['teacher']->user)->post(interventionSaveUrl($s), [
        'period_grade_id' => $s['grade']->id,
        'items' => [],
    ])->assertForbidden();
});

it('refuses an action not suggested for the student status', function () {
    $s = interventionSetup();

    $this->actingAs($s['teacher']->user)->post(interventionSaveUrl($s), [
        'period_grade_id' => $s['grade']->id,
        'items' => [['intervention_type_id' => $s['other']->id, 'remarks' => 'Not suggested.']],
    ])->assertSessionHasErrors('items');

    expect(StudentIntervention::count())->toBe(0);
});

it('keeps other teachers and other roles out of intervention updates', function () {
    $s = interventionSetup();
    $url = interventionSaveUrl($s);
    $payload = ['period_grade_id' => $s['grade']->id, 'items' => []];

    $this->actingAs(Teacher::factory()->create()->user)->post($url, $payload)->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'student']))->post($url, $payload)->assertForbidden();
});
