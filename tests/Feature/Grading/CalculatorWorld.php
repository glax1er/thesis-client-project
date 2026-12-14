<?php

use App\Enums\ClassPeriodStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AssessmentItem;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradeComponent;
use App\Models\GradeScaleRow;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Score;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StatusRule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\WeightProfile;

/**
 * Shared test world builder for the grading service tests. Not a test
 * file itself (no *Test suffix); included via require_once.
 */

/**
 * Hand-picked transmutation bands from the DO 015 adjusted table
 * (full generated table is covered by the seeder tests in Step D).
 * Sparse on purpose: lookup only needs the bands around the values
 * these tests exercise.
 *
 * @return array<string, string> min_score (initial grade) => term grade
 */
function calculatorTransmutationBands(): array
{
    return [
        '0.00' => '60',
        '46.67' => '70',
        '60.67' => '73',
        '65.34' => '74',
        '70.00' => '75',
        '71.18' => '76',
        '74.72' => '79',
        '75.90' => '80',
        '80.62' => '84',
        '81.80' => '85',
        '82.98' => '86',
        '84.16' => '87',
        '87.70' => '90',
        '88.88' => '91',
        '90.06' => '92',
        '99.50' => '100',
    ];
}

/**
 * Build a full grading world: scheme (+ scale rows + status rules),
 * profile, offering, class period, one enrolled student.
 *
 * @param  array<string, string>  $weights  component code => weight
 * @return array<string, mixed>
 */
function calculatorWorld(bool $usesTransmutation = true, array $weights = ['WW' => '25', 'PT' => '50', 'EX' => '25'], bool $descriptors = true): array
{
    $scheme = GradingScheme::factory()->create([
        'passing_grade' => '75.00',
        'decimal_places' => 2,
        'is_default' => false,
        'uses_transmutation' => $usesTransmutation,
    ]);

    foreach (calculatorTransmutationBands() as $min => $term) {
        GradeScaleRow::create([
            'grading_scheme_id' => $scheme->id,
            'type' => GradeScaleRow::TYPE_TRANSMUTATION,
            'min_score' => $min,
            'numeric_equivalent' => $term,
        ]);
    }

    if ($descriptors) {
        foreach ([['0.00', 'Beginning'], ['75.00', 'Developing'], ['85.00', 'Proficient']] as [$min, $label]) {
            GradeScaleRow::create([
                'grading_scheme_id' => $scheme->id,
                'type' => GradeScaleRow::TYPE_DESCRIPTOR,
                'min_score' => $min,
                'descriptive_equivalent' => $label,
            ]);
        }
    }

    foreach ([['Red', 'At Risk', '0.00'], ['Yellow', 'For Support', '75.00'], ['Green', 'On Track', '85.00']] as [$color, $label, $min]) {
        StatusRule::create([
            'grading_scheme_id' => $scheme->id,
            'color' => $color,
            'label' => $label,
            'min_score' => $min,
        ]);
    }

    $components = [];
    $sequence = 0;

    foreach (['WW' => 'Written Works', 'PT' => 'Performance Tasks', 'EX' => 'Examinations'] as $code => $name) {
        $components[$code] = GradeComponent::factory()->create([
            'grading_scheme_id' => $scheme->id,
            'code' => $code,
            'name' => $name,
            'sequence' => ++$sequence,
        ]);
    }

    $profile = WeightProfile::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Test Profile',
    ]);

    foreach ($weights as $code => $weight) {
        $profile->components()->attach($components[$code]->id, ['weight' => $weight]);
    }

    $semester = Semester::factory()->create();
    $section = Section::factory()->create(['year_level' => 'Grade 11']);
    $subject = Subject::factory()->create();

    $offering = ClassOffering::create([
        'semester_id' => $semester->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'teacher_id' => null,
        'room' => null,
        'grading_scheme_id' => $scheme->id,
        'weight_profile_id' => $profile->id,
    ]);

    $period = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Term 1',
        'sequence' => 1,
    ]);

    $classPeriod = ClassPeriod::create([
        'class_offering_id' => $offering->id,
        'grading_period_id' => $period->id,
        'status' => ClassPeriodStatus::Draft,
    ]);

    $enrollment = Enrollment::create([
        'student_id' => Student::factory()->create()->id,
        'section_id' => $section->id,
        'semester_id' => $semester->id,
        'status' => EnrollmentStatus::Enrolled,
    ]);

    return [
        'scheme' => $scheme,
        'components' => $components,
        'profile' => $profile,
        'offering' => $offering,
        'classPeriod' => $classPeriod,
        'enrollment' => $enrollment,
    ];
}

/**
 * Add one assessment item for a component with a score row giving the
 * component exactly $percent percent (raw = percent × 100 of 10000).
 */
function calculatorScore(array $world, string $code, string $percent, bool $missing = false): void
{
    $item = AssessmentItem::create([
        'class_period_id' => $world['classPeriod']->id,
        'grade_component_id' => $world['components'][$code]->id,
        'title' => $code.' item',
        'given_on' => null,
        'max_score' => '10000.00',
        'sequence' => 1,
    ]);

    Score::create([
        'assessment_item_id' => $item->id,
        'enrollment_id' => $world['enrollment']->id,
        'raw_score' => $missing ? null : bcmul($percent, '100', 2),
        'is_missing' => $missing,
    ]);
}

/** The same percent for every component present in the profile. */
function calculatorUniformScores(array $world, string $percent): void
{
    foreach ($world['profile']->components as $component) {
        calculatorScore($world, $component->code, $percent);
    }
}
