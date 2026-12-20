<?php

use App\Enums\ClassPeriodStatus;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradeComponent;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WeightProfile;
use Inertia\Testing\AssertableInertia as Assert;

function worksheetSetup(array $weights = ['WW' => 20, 'PT' => 50, 'EX' => 30], bool $withProfile = true): array
{
    $scheme = GradingScheme::factory()->asDefault()->create();
    $term = GradingPeriod::factory()->create(['grading_scheme_id' => $scheme->id, 'name' => 'Term 1', 'sequence' => 1]);
    $profile = WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id]);

    $components = [];
    $sequence = 1;
    foreach ($weights as $code => $weight) {
        $components[$code] = GradeComponent::factory()->create([
            'grading_scheme_id' => $scheme->id, 'code' => $code, 'name' => $code, 'sequence' => $sequence++,
        ]);
        $profile->components()->attach($components[$code]->id, ['weight' => $weight]);
    }

    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['weight_profile_id' => $withProfile ? $profile->id : null]);
    $semester = Semester::factory()->current()->create();
    $offering = ClassOffering::factory()->create([
        'semester_id' => $semester->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
    ]);

    return compact('scheme', 'term', 'profile', 'components', 'teacher', 'offering');
}

function worksheetUrl(string $name, array $setup, array $extra = []): string
{
    return route($name, [$setup['offering'], $setup['term'], ...$extra]);
}

it('creates the class period lazily and lists the active students', function () {
    $s = worksheetSetup();
    Enrollment::factory()->count(2)->create([
        'section_id' => $s['offering']->section_id, 'semester_id' => $s['offering']->semester_id,
    ]);

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/worksheet')
            ->where('blocked', null)
            ->where('period.status', 'not_started')
            ->has('components', 3)
            ->has('students', 2));

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))->assertOk();
    expect(ClassPeriod::count())->toBe(1);
});

it('shows only the components of the weight profile', function () {
    $s = worksheetSetup(['WW' => 20, 'PT' => 80]);

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertInertia(fn (Assert $page) => $page
            ->has('components', 2)
            ->where('components.0.code', 'WW')
            ->where('components.1.code', 'PT'));
});

it('blocks a class without a usable weight profile', function () {
    $s = worksheetSetup(withProfile: false);

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->whereNot('blocked', null));

    expect(ClassPeriod::count())->toBe(0);
});

it('keeps other teachers and other roles out', function () {
    $s = worksheetSetup();
    $other = Teacher::factory()->create();
    $student = User::factory()->create(['role' => 'student']);

    $this->actingAs($other->user)->get(worksheetUrl('teacher.worksheet.show', $s))->assertForbidden();
    $this->actingAs($student)->get(worksheetUrl('teacher.worksheet.show', $s))->assertForbidden();
    $this->actingAs($other->user)->post(worksheetUrl('teacher.worksheet.columns.store', $s), [
        'grade_component_id' => $s['components']['WW']->id,
    ])->assertForbidden();
});

it('adds columns with automatic titles and sequence and starts the draft', function () {
    $s = worksheetSetup();
    $url = worksheetUrl('teacher.worksheet.columns.store', $s);
    $payload = ['grade_component_id' => $s['components']['WW']->id];

    $this->actingAs($s['teacher']->user)->post($url, $payload)->assertRedirect();
    $this->actingAs($s['teacher']->user)->post($url, $payload + ['max_score' => 20])->assertRedirect();

    $period = ClassPeriod::firstOrFail();
    expect($period->status)->toBe(ClassPeriodStatus::Draft)
        ->and($period->assessmentItems()->orderBy('sequence')->pluck('title')->all())->toBe(['WW 1', 'WW 2'])
        ->and($period->assessmentItems()->orderBy('sequence')->pluck('sequence')->all())->toBe([1, 2]);
});

it('refuses a component that is not in the profile', function () {
    $s = worksheetSetup(['WW' => 20, 'PT' => 80]);
    $stranger = GradeComponent::factory()->create(['grading_scheme_id' => $s['scheme']->id, 'code' => 'EX', 'sequence' => 9]);

    $this->actingAs($s['teacher']->user)
        ->post(worksheetUrl('teacher.worksheet.columns.store', $s), ['grade_component_id' => $stranger->id])
        ->assertSessionHasErrors('grade_component_id');
});

it('edits a column but never below an entered score', function () {
    $s = worksheetSetup();
    $this->actingAs($s['teacher']->user)->post(worksheetUrl('teacher.worksheet.columns.store', $s), [
        'grade_component_id' => $s['components']['WW']->id, 'max_score' => 20,
    ]);
    $item = ClassPeriod::firstOrFail()->assessmentItems()->firstOrFail();
    Score::create(['assessment_item_id' => $item->id, 'enrollment_id' => Enrollment::factory()->create()->id, 'raw_score' => 15]);
    $url = worksheetUrl('teacher.worksheet.columns.update', $s, [$item]);

    $this->actingAs($s['teacher']->user)->patch($url, ['title' => 'Quiz 1', 'max_score' => 10])
        ->assertSessionHasErrors('max_score');
    $this->actingAs($s['teacher']->user)->patch($url, ['title' => 'Quiz 1', 'given_on' => '2026-08-20', 'max_score' => 25])
        ->assertSessionHasNoErrors();

    expect($item->fresh()->title)->toBe('Quiz 1')->and($item->fresh()->max_score)->toBe('25.00');
});

it('removes a column, asking for confirmation when it has scores', function () {
    $s = worksheetSetup();
    $this->actingAs($s['teacher']->user)->post(worksheetUrl('teacher.worksheet.columns.store', $s), [
        'grade_component_id' => $s['components']['WW']->id, 'max_score' => 20,
    ]);
    $item = ClassPeriod::firstOrFail()->assessmentItems()->firstOrFail();
    Score::create(['assessment_item_id' => $item->id, 'enrollment_id' => Enrollment::factory()->create()->id, 'raw_score' => 5]);
    $url = worksheetUrl('teacher.worksheet.columns.destroy', $s, [$item]);

    $this->actingAs($s['teacher']->user)->delete($url)->assertSessionHasErrors('confirm');
    expect($item->fresh())->not->toBeNull();

    $this->actingAs($s['teacher']->user)->delete($url, ['confirm' => true])->assertSessionHasNoErrors();
    expect($item->fresh())->toBeNull()->and(Score::count())->toBe(0);
});

it('refuses column changes once the term is submitted', function () {
    $s = worksheetSetup();
    ClassPeriod::create([
        'class_offering_id' => $s['offering']->id,
        'grading_period_id' => $s['term']->id,
        'status' => ClassPeriodStatus::Submitted,
    ]);

    $this->actingAs($s['teacher']->user)
        ->post(worksheetUrl('teacher.worksheet.columns.store', $s), ['grade_component_id' => $s['components']['WW']->id])
        ->assertForbidden();
});
