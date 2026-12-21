<?php

use App\Enums\ClassPeriodStatus;
use App\Models\AssessmentItem;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\PeriodGrade;
use App\Models\Score;
use App\Models\StatusRule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../../Helpers/worksheet.php';

function scoreSetup(): array
{
    $s = worksheetSetup();
    $s['scheme']->forceFill(['uses_transmutation' => false])->save();

    foreach ([['red', 'Red', 0], ['yellow', 'Yellow', 75], ['green', 'Green', 85]] as [$color, $label, $min]) {
        StatusRule::forceCreate(['grading_scheme_id' => $s['scheme']->id, 'color' => $color, 'label' => $label, 'min_score' => $min]);
    }

    $s['period'] = ClassPeriod::create([
        'class_offering_id' => $s['offering']->id,
        'grading_period_id' => $s['term']->id,
        'status' => ClassPeriodStatus::Draft,
    ]);

    foreach (['WW' => 40, 'PT' => 50, 'EX' => 40] as $code => $max) {
        $s['items'][$code] = AssessmentItem::create([
            'class_period_id' => $s['period']->id,
            'grade_component_id' => $s['components'][$code]->id,
            'title' => "{$code} 1", 'max_score' => $max, 'sequence' => 1,
        ]);
    }

    $s['enrollment'] = Enrollment::factory()->create([
        'section_id' => $s['offering']->section_id,
        'semester_id' => $s['offering']->semester_id,
    ]);

    return $s;
}

function cell(AssessmentItem $item, Enrollment $enrollment, ?string $score, bool $missing = false): array
{
    return [
        'assessment_item_id' => $item->id,
        'enrollment_id' => $enrollment->id,
        'raw_score' => $score,
        'is_missing' => $missing,
    ];
}

function saveCells(array $s, array $cells, ?User $as = null)
{
    return test()->actingAs($as ?? $s['teacher']->user)
        ->postJson(worksheetUrl('teacher.worksheet.scores.store', $s), ['cells' => $cells]);
}

function fullScores(array $s): array
{
    return [
        cell($s['items']['WW'], $s['enrollment'], '30'),
        cell($s['items']['PT'], $s['enrollment'], '45'),
        cell($s['items']['EX'], $s['enrollment'], '24'),
    ];
}

it('saves scores, recomputes the draft result and returns it on the next load', function () {
    $s = scoreSetup();

    saveCells($s, fullScores($s))->assertRedirect();

    $grade = PeriodGrade::firstOrFail();
    // WW 75% x 20 + PT 90% x 50 + EX 60% x 30 = 78.00 -> Yellow (75-84)
    expect((float) $grade->initial_grade)->toBe(78.0)
        ->and((float) $grade->total_grade)->toBe(78.0)
        ->and($grade->status_color)->toBe('yellow');

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertInertia(fn (Assert $page) => $page
            ->has('scores', 3)
            ->where("scores.{$s['enrollment']->id}-{$s['items']['WW']->id}.raw_score", '30.00')
            ->where('results.0.initial_grade', '78.00')
            ->where('results.0.term_grade', '78.00')
            ->where('results.0.status_color', 'yellow')
            ->where('results.0.status_label', 'Yellow')
            ->where('results.0.is_complete', true)
            ->has('saveScoresUrl'));
});

it('starts the draft on the first save', function () {
    $s = scoreSetup();
    $s['period']->update(['status' => ClassPeriodStatus::NotStarted]);

    saveCells($s, fullScores($s))->assertRedirect();

    expect($s['period']->fresh()->status)->toBe(ClassPeriodStatus::Draft);
});

it('treats missing as zero, zero as a real score and blank as pending', function () {
    $s = scoreSetup();
    saveCells($s, fullScores($s));

    // Missing: WW counts 0 of 40 -> (0x20 + 90x50 + 60x30) / 100 = 63 -> Red
    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], null, true)])->assertRedirect();
    expect((float) PeriodGrade::firstOrFail()->total_grade)->toBe(63.0)
        ->and(PeriodGrade::firstOrFail()->status_color)->toBe('red');

    // A real zero gives the same grade
    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], '0')]);
    expect((float) PeriodGrade::firstOrFail()->total_grade)->toBe(63.0)
        ->and(Score::where('raw_score', 0)->count())->toBe(1);

    // Blank: the row is removed, WW is skipped -> (90x50 + 60x30) / 80 = 78.75 -> 79, incomplete
    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], null)]);
    $grade = PeriodGrade::firstOrFail();
    expect(Score::where('assessment_item_id', $s['items']['WW']->id)->count())->toBe(0)
        ->and((float) $grade->initial_grade)->toBe(78.75)
        ->and((float) $grade->total_grade)->toBe(79.0);

    $this->actingAs($s['teacher']->user)->get(worksheetUrl('teacher.worksheet.show', $s))
        ->assertInertia(fn (Assert $page) => $page->where('results.0.is_complete', false));
});

it('refuses a score above the maximum', function () {
    $s = scoreSetup();

    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], '41')])
        ->assertJsonValidationErrors(['cells.0.raw_score']);

    expect(Score::count())->toBe(0);
});

it('refuses scores for a column without a maximum', function () {
    $s = scoreSetup();
    $s['items']['WW']->update(['max_score' => null]);

    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], '10')])
        ->assertJsonValidationErrors(['cells.0.raw_score']);
    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], null, true)])
        ->assertJsonValidationErrors(['cells.0.raw_score']);
});

it('refuses a missing mark that also carries a score', function () {
    $s = scoreSetup();

    saveCells($s, [cell($s['items']['WW'], $s['enrollment'], '10', true)])
        ->assertJsonValidationErrors(['cells.0.is_missing']);
});

it('refuses an enrollment from another class or an inactive student', function () {
    $s = scoreSetup();
    $stranger = Enrollment::factory()->create();
    $inactive = Enrollment::factory()->create([
        'section_id' => $s['offering']->section_id,
        'semester_id' => $s['offering']->semester_id,
        'student_id' => Student::factory()->inactive(),
    ]);

    saveCells($s, [cell($s['items']['WW'], $stranger, '10')])->assertJsonValidationErrors(['cells.0.enrollment_id']);
    saveCells($s, [cell($s['items']['WW'], $inactive, '10')])->assertJsonValidationErrors(['cells.0.enrollment_id']);
    expect(Score::count())->toBe(0);
});

it('refuses a column that belongs to another class period', function () {
    $s = scoreSetup();
    $otherPeriod = ClassPeriod::create([
        'class_offering_id' => ClassOffering::factory()->create()->id,
        'grading_period_id' => $s['term']->id,
    ]);
    $foreign = AssessmentItem::create([
        'class_period_id' => $otherPeriod->id,
        'grade_component_id' => $s['components']['WW']->id,
        'title' => 'Foreign', 'max_score' => 10, 'sequence' => 1,
    ]);

    saveCells($s, [cell($foreign, $s['enrollment'], '5')])->assertJsonValidationErrors(['cells.0.assessment_item_id']);
});

it('refuses saves once the term is submitted or approved', function (ClassPeriodStatus $status) {
    $s = scoreSetup();
    $s['period']->update(['status' => $status]);

    saveCells($s, fullScores($s))->assertForbidden();
    expect(Score::count())->toBe(0);
})->with([ClassPeriodStatus::Submitted, ClassPeriodStatus::Approved]);

it('keeps other teachers and other roles out', function () {
    $s = scoreSetup();

    saveCells($s, fullScores($s), Teacher::factory()->create()->user)->assertForbidden();
    saveCells($s, fullScores($s), User::factory()->create(['role' => 'student']))->assertForbidden();
    expect(Score::count())->toBe(0);
});

it('never touches a posted result', function () {
    $s = scoreSetup();
    PeriodGrade::forceCreate([
        'class_period_id' => $s['period']->id,
        'enrollment_id' => $s['enrollment']->id,
        'total_grade' => 90, 'initial_grade' => 90,
        'status_color' => 'green', 'status_label' => 'Green',
        'is_posted' => true,
    ]);

    saveCells($s, fullScores($s))->assertRedirect();

    $grade = PeriodGrade::firstOrFail();
    expect((float) $grade->total_grade)->toBe(90.0)->and($grade->status_color)->toBe('green');
});

it('requires at least one cell', function () {
    $s = scoreSetup();

    saveCells($s, [])->assertJsonValidationErrors(['cells']);
});
