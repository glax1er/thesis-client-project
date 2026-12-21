<?php

use App\Enums\ClassPeriodStatus;
use App\Models\AssessmentItem;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\Score;
use App\Models\Teacher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../../Helpers/worksheet.php';

function postSetup(bool $allComplete = true): array
{
    $s = worksheetSetup();
    $s['period'] = ClassPeriod::create([
        'class_offering_id' => $s['offering']->id,
        'grading_period_id' => $s['term']->id,
        'status' => ClassPeriodStatus::Draft,
    ]);
    $s['enrollments'] = collect([Enrollment::factory()->create([
        'section_id' => $s['offering']->section_id,
        'semester_id' => $s['offering']->semester_id,
    ])]);
    if (! $allComplete) {
        $s['enrollments']->push(Enrollment::factory()->create([
            'section_id' => $s['offering']->section_id,
            'semester_id' => $s['offering']->semester_id,
        ]));
    }

    foreach ($s['components'] as $component) {
        $item = AssessmentItem::create([
            'class_period_id' => $s['period']->id,
            'grade_component_id' => $component->id,
            'title' => $component->code.' 1',
            'max_score' => '100.00',
            'sequence' => 1,
        ]);
        foreach ($s['enrollments'] as $studentIndex => $enrollment) {
            if (! $allComplete && $studentIndex === 1 && $component->code === array_key_last($s['components'])) {
                continue;
            }
            Score::create([
                'assessment_item_id' => $item->id,
                'enrollment_id' => $enrollment->id,
                'raw_score' => '90.00',
            ]);
        }
    }

    return $s;
}

function postUrl(array $s): string
{
    return route('teacher.worksheet.post', [$s['offering'], $s['term']]);
}

it('posts a complete period and marks it submitted', function () {
    $s = postSetup();

    $this->actingAs($s['teacher']->user)->post(postUrl($s))->assertRedirect();

    expect($s['period']->fresh()->status)->toBe(ClassPeriodStatus::Submitted)
        ->and($s['period']->fresh()->submitted_at)->not->toBeNull()
        ->and($s['period']->periodGrades()->where('is_posted', true)->count())->toBe(1);
});

it('rejects submission with incomplete students and leaves the period unchanged', function () {
    $s = postSetup(allComplete: false);

    $this->actingAs($s['teacher']->user)->from('/worksheet')->post(postUrl($s))
        ->assertRedirect('/worksheet')
        ->assertSessionHasErrors('post');

    expect(session('errors')->first('post'))->toContain($s['enrollments'][1]->student->student_no);

    expect($s['period']->fresh()->status)->toBe(ClassPeriodStatus::Draft)
        ->and($s['period']->fresh()->submitted_at)->toBeNull()
        ->and($s['period']->periodGrades()->where('is_posted', true)->count())->toBe(0);
});

it('requires the assigned teacher and an editable period to submit', function () {
    $s = postSetup();
    $otherTeacher = Teacher::factory()->create();

    $this->actingAs($otherTeacher->user)->post(postUrl($s))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'student']))->post(postUrl($s))->assertForbidden();

    $s['period']->update(['status' => ClassPeriodStatus::Submitted]);
    $this->actingAs($s['teacher']->user)->post(postUrl($s))->assertForbidden();
});

it('shows submitted periods on the admin approvals screen', function () {
    $s = postSetup();
    $s['period']->update(['status' => ClassPeriodStatus::Submitted]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.class-periods.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/class-periods/index')
            ->has('periods', 1)
            ->where('periods.0.status', 'submitted'));
});

it('approves submitted periods and records the admin and timestamp', function () {
    $s = postSetup();
    $s['period']->update(['status' => ClassPeriodStatus::Submitted]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch(route('admin.class-periods.approve', $s['period']))->assertRedirect();

    expect($s['period']->fresh()->status)->toBe(ClassPeriodStatus::Approved)
        ->and($s['period']->fresh()->approved_by)->toBe($admin->id)
        ->and($s['period']->fresh()->approved_at)->not->toBeNull();
});

it('prevents non-admins from opening or approving submitted periods', function () {
    $s = postSetup();
    $s['period']->update(['status' => ClassPeriodStatus::Submitted]);
    $teacher = $s['teacher']->user;

    $this->actingAs($teacher)->get(route('admin.class-periods.index'))->assertForbidden();
    $this->actingAs($teacher)->patch(route('admin.class-periods.approve', $s['period']))->assertForbidden();
});

it('does not approve a period that has not been submitted', function () {
    $s = postSetup();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch(route('admin.class-periods.approve', $s['period']))->assertForbidden();
    expect($s['period']->fresh()->status)->toBe(ClassPeriodStatus::Draft);
});
