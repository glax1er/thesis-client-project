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
use App\Models\InterventionType;
use App\Models\Score;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StatusRule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\WeightProfile;
use App\Services\Grading\GradeCalculator;
use Database\Seeders\SchemeSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

function runSchemeSeeder(): void
{
    Artisan::call('db:seed', ['--class' => SchemeSeeder::class, '--force' => true]);
}

it('seeds the SHS 2026-27 rulebook exactly once, however often it runs', function () {
    runSchemeSeeder();
    runSchemeSeeder();

    expect(GradingScheme::count())->toBe(1)
        ->and(GradingPeriod::count())->toBe(3)
        ->and(GradeComponent::count())->toBe(3)
        ->and(WeightProfile::count())->toBe(7)
        ->and(StatusRule::count())->toBe(3)
        ->and(InterventionType::count())->toBe(4);

    $scheme = GradingScheme::firstOrFail();
    expect($scheme->name)->toBe('SHS 2026-27')
        ->and($scheme->passing_grade)->toBe('75.00')
        ->and($scheme->uses_transmutation)->toBeTrue()
        ->and($scheme->is_default)->toBeTrue();

    // 41 transmutation bands (TG 60..100), 19 profile items, 5 suggestions.
    expect(GradeScaleRow::where('type', GradeScaleRow::TYPE_TRANSMUTATION)->count())->toBe(41)
        ->and(DB::table('weight_profile_items')->count())->toBe(19)
        ->and(DB::table('status_rule_actions')->count())->toBe(5);
});

it('keeps the whole db:seed runnable twice without duplicates', function () {
    Artisan::call('db:seed', ['--force' => true]);
    Artisan::call('db:seed', ['--force' => true]);

    expect(GradingScheme::where('name', 'SHS 2026-27')->count())->toBe(1)
        ->and(WeightProfile::count())->toBe(7);
});

it('seeds three unweighted terms (equal average) and the WW/PT/EX components', function () {
    runSchemeSeeder();

    $periods = GradingPeriod::orderBy('sequence')->get();
    expect($periods->pluck('name')->all())->toBe(['Term 1', 'Term 2', 'Term 3'])
        ->and($periods->every(fn ($p) => $p->parent_id === null && $p->final_weight === null))->toBeTrue();

    $components = GradeComponent::orderBy('sequence')->get();
    expect($components->pluck('code')->all())->toBe(['WW', 'PT', 'EX'])
        ->and($components->pluck('name')->all())->toBe(['Written Works', 'Performance Tasks', 'Examinations']);
});

it('seeds the DO 015 weight profiles, omitting components where the profile has none', function () {
    runSchemeSeeder();

    $weightsOf = function (string $name) {
        $profile = WeightProfile::where('name', $name)->firstOrFail();

        return $profile->components
            ->mapWithKeys(fn ($c) => [$c->code => (string) $c->pivot->weight])
            ->all();
    };

    expect($weightsOf('Core and academic electives'))->toBe(['WW' => '20.00', 'PT' => '50.00', 'EX' => '30.00'])
        ->and($weightsOf('Field Exposure, Arts Apprenticeship, Creative Production'))->toBe(['WW' => '15.00', 'PT' => '70.00', 'EX' => '15.00'])
        ->and($weightsOf('Arts, Sports, Health and Wellness electives'))->toBe(['WW' => '20.00', 'PT' => '60.00', 'EX' => '20.00'])
        ->and($weightsOf('Research electives and Design and Innovation'))->toBe(['WW' => '40.00', 'PT' => '60.00'])
        ->and($weightsOf('TechPro electives'))->toBe(['WW' => '15.00', 'PT' => '65.00', 'EX' => '20.00'])
        ->and($weightsOf('Work Immersion'))->toBe(['WW' => '20.00', 'PT' => '80.00'])
        ->and($weightsOf('Grade 12 not yet on Strengthened SHS (DO 8 2015) core'))->toBe(['WW' => '25.00', 'PT' => '50.00', 'EX' => '25.00']);
});

it('seeds status colors and intervention suggestions', function () {
    runSchemeSeeder();

    $rules = StatusRule::orderBy('min_score')->get()
        ->mapWithKeys(fn ($r) => [$r->color => (string) $r->min_score]);
    expect($rules->all())->toBe(['Red' => '0.00', 'Yellow' => '75.00', 'Green' => '85.00']);

    $suggestionsOf = fn (string $color) => StatusRule::where('color', $color)->firstOrFail()
        ->interventionTypes->pluck('name')->sort()->values()->all();

    expect($suggestionsOf('Green'))->toBe(['Reinforcement'])
        ->and($suggestionsOf('Yellow'))->toBe(['One-on-One Consultation'])
        ->and($suggestionsOf('Red'))->toBe(['One-on-One Consultation', 'Parent Conference', 'Remedial Classes']);

    expect(InterventionType::orderBy('name')->pluck('name')->all())
        ->toBe(['One-on-One Consultation', 'Parent Conference', 'Reinforcement', 'Remedial Classes']);
});

it('generates the adjusted transmutation bands with every published anchor exact', function () {
    runSchemeSeeder();

    $scheme = GradingScheme::where('name', 'SHS 2026-27')->firstOrFail();
    $bands = GradeScaleRow::where('grading_scheme_id', $scheme->id)
        ->where('type', GradeScaleRow::TYPE_TRANSMUTATION)
        ->pluck('numeric_equivalent', 'min_score')
        ->map(fn ($v) => (string) $v)
        ->all();

    // Published sample rows (min initial -> term grade), as strings
    // with the decimal(6,2) rendering.
    $anchors = [
        '99.50' => '100.00',
        '98.32' => '99.00',
        '97.14' => '98.00',
        '90.06' => '92.00',
        '87.70' => '90.00',
        '81.80' => '85.00',
        '75.90' => '80.00',
        '71.18' => '76.00',
        '70.00' => '75.00',
        '65.34' => '74.00',
        '60.67' => '73.00',
        '46.67' => '70.00',
        '0.00' => '60.00',
    ];

    foreach ($anchors as $min => $term) {
        expect($bands)->toHaveKey($min)
            ->and($bands[$min])->toBe($term);
    }

    // Boundary behaviour through the calculator's lower-bound lookup.
    expect(seededTermForInitial($scheme, '69.99'))->toBe('74')
        ->and(seededTermForInitial($scheme, '70.00'))->toBe('75');
});

/**
 * Run one WW-only calculation against the seeded scheme and return the
 * resulting term grade for an exact initial percentage.
 */
function seededTermForInitial(GradingScheme $scheme, string $initialPercent): string
{
    $ww = GradeComponent::where('grading_scheme_id', $scheme->id)->where('code', 'WW')->firstOrFail();

    $profile = WeightProfile::create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Anchor Test '.$initialPercent,
    ]);
    $profile->components()->attach($ww->id, ['weight' => '100.00']);

    $semester = Semester::factory()->create();
    $section = Section::factory()->create(['year_level' => 'Grade 11']);
    $offering = ClassOffering::create([
        'semester_id' => $semester->id,
        'section_id' => $section->id,
        'subject_id' => Subject::factory()->create()->id,
        'teacher_id' => null,
        'room' => null,
        'grading_scheme_id' => $scheme->id,
        'weight_profile_id' => $profile->id,
    ]);
    $classPeriod = ClassPeriod::create([
        'class_offering_id' => $offering->id,
        'grading_period_id' => GradingPeriod::where('grading_scheme_id', $scheme->id)->where('name', 'Term 1')->firstOrFail()->id,
        'status' => ClassPeriodStatus::Draft,
    ]);
    $enrollment = Enrollment::create([
        'student_id' => Student::factory()->create()->id,
        'section_id' => $section->id,
        'semester_id' => $semester->id,
        'status' => EnrollmentStatus::Enrolled,
    ]);
    $item = AssessmentItem::create([
        'class_period_id' => $classPeriod->id,
        'grade_component_id' => $ww->id,
        'title' => 'Anchor item',
        'max_score' => '10000.00',
        'sequence' => 1,
    ]);
    Score::create([
        'assessment_item_id' => $item->id,
        'enrollment_id' => $enrollment->id,
        'raw_score' => bcmul($initialPercent, '100', 2),
        'is_missing' => false,
    ]);

    $result = app(GradeCalculator::class)->calculate($classPeriod, $enrollment);

    return bcadd((string) $result->totalGrade, '0', 0);
}
