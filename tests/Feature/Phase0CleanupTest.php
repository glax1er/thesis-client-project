<?php

use App\Enums\EnrollmentStatus;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\ClassStatusRule;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Guardian;
use App\Models\InterventionType;
use App\Models\PeriodGrade;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StatusRule;
use App\Models\Student;
use App\Models\StudentIntervention;
use App\Models\Subject;
use App\Models\User;
use App\Models\WeightProfile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function phase0Scheme(array $attrs = []): GradingScheme
{
    return GradingScheme::create(array_merge([
        'name' => 'Scheme '.Str::random(8),
        'passing_grade' => 75,
        'decimal_places' => 2,
        'is_default' => false,
    ], $attrs));
}

function phase0Offering(array $overrides = []): ClassOffering
{
    $suffix = Str::random(8);

    $year = SchoolYear::create(['name' => 'SY '.$suffix, 'is_current' => false]);
    $semester = Semester::create([
        'school_year_id' => $year->id,
        'name' => 'Sem '.$suffix,
        'is_current' => false,
    ]);
    $section = Section::create(['code' => 'SEC-'.$suffix]);
    $subject = Subject::create([
        'code' => 'SUB-'.$suffix,
        'title' => 'Subject '.$suffix,
        'is_active' => true,
    ]);

    return ClassOffering::create(array_merge([
        'semester_id' => $semester->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'teacher_id' => null,
        'room' => null,
    ], $overrides));
}

function phase0Enrollment(ClassOffering $offering): Enrollment
{
    $user = User::factory()->create();
    $student = Student::create([
        'user_id' => $user->id,
        'student_no' => 'S'.Str::random(10),
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'is_active' => true,
    ]);

    return Enrollment::create([
        'student_id' => $student->id,
        'section_id' => $offering->section_id,
        'semester_id' => $offering->semester_id,
        'status' => EnrollmentStatus::Enrolled,
    ]);
}

/**
 * Build an offering + grading period + class period + enrollment chain.
 *
 * @return array{0: ClassOffering, 1: ClassPeriod, 2: Enrollment}
 */
function phase0ClassPeriodChain(?GradingScheme $scheme = null): array
{
    $scheme ??= phase0Scheme(['is_default' => true]);
    $offering = phase0Offering(['grading_scheme_id' => $scheme->id]);
    $period = GradingPeriod::create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Quarter 1',
        'sequence' => 1,
    ]);
    $classPeriod = ClassPeriod::create([
        'class_offering_id' => $offering->id,
        'grading_period_id' => $period->id,
    ]);
    $enrollment = phase0Enrollment($offering);

    return [$offering, $classPeriod, $enrollment];
}

it('rejects duplicate min_score within the same grading scheme', function () {
    $scheme = phase0Scheme();
    $other = phase0Scheme();

    StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'green', 'label' => 'Good', 'min_score' => 90]);
    StatusRule::create(['grading_scheme_id' => $other->id, 'color' => 'green', 'label' => 'Good', 'min_score' => 90]);

    expect(fn () => StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'red', 'label' => 'Bad', 'min_score' => 90]))
        ->toThrow(QueryException::class);
});

it('rejects duplicate min_score within the same class offering override set', function () {
    $offering = phase0Offering();
    $otherOffering = phase0Offering();

    ClassStatusRule::create(['class_offering_id' => $offering->id, 'color' => 'green', 'label' => 'Good', 'min_score' => 90]);
    ClassStatusRule::create(['class_offering_id' => $otherOffering->id, 'color' => 'green', 'label' => 'Good', 'min_score' => 90]);

    expect(fn () => ClassStatusRule::create(['class_offering_id' => $offering->id, 'color' => 'red', 'label' => 'Bad', 'min_score' => 90]))
        ->toThrow(QueryException::class);
});

it('restricts deleting a user referenced as period grade poster', function () {
    [, $classPeriod, $enrollment] = phase0ClassPeriodChain();
    $poster = User::factory()->create();

    PeriodGrade::create([
        'class_period_id' => $classPeriod->id,
        'enrollment_id' => $enrollment->id,
        'is_posted' => true,
        'posted_by' => $poster->id,
    ]);

    expect(fn () => $poster->delete())->toThrow(QueryException::class);
});

it('restricts deleting a user referenced as class period approver', function () {
    $approver = User::factory()->create();
    [, $classPeriod] = phase0ClassPeriodChain();
    $classPeriod->update(['approved_by' => $approver->id]);

    expect(fn () => $approver->delete())->toThrow(QueryException::class);
});

it('restricts deleting a user referenced as intervention recorder', function () {
    [, $classPeriod, $enrollment] = phase0ClassPeriodChain();
    $recorder = User::factory()->create();
    $periodGrade = PeriodGrade::create([
        'class_period_id' => $classPeriod->id,
        'enrollment_id' => $enrollment->id,
    ]);
    $type = InterventionType::create(['name' => 'Tutoring '.Str::random(8)]);

    StudentIntervention::create([
        'period_grade_id' => $periodGrade->id,
        'intervention_type_id' => $type->id,
        'recorded_by' => $recorder->id,
    ]);

    expect(fn () => $recorder->delete())->toThrow(QueryException::class);
});

it('still deletes an unreferenced user', function () {
    $user = User::factory()->create();

    $user->delete();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

it('defaults guardian is_active to true and casts it to boolean', function () {
    $user = User::factory()->create();
    $guardian = Guardian::create([
        'user_id' => $user->id,
        'full_name' => 'Maria Clara',
    ]);

    // DB default applies on insert; re-read the row to see it (same as Student).
    expect($guardian->fresh()->is_active)->toBeTrue();

    $guardian->update(['is_active' => false]);

    expect($guardian->fresh()->is_active)->toBeFalse();
});

it('throws when the offering weight profile belongs to a different scheme', function () {
    $schemeA = phase0Scheme(['is_default' => true]);
    $schemeB = phase0Scheme();
    $profileB = WeightProfile::create(['grading_scheme_id' => $schemeB->id, 'name' => 'Profile B']);
    $offering = phase0Offering([
        'grading_scheme_id' => $schemeA->id,
        'weight_profile_id' => $profileB->id,
    ]);

    expect(fn () => $offering->refresh()->effectiveWeightProfile())
        ->toThrow(RuntimeException::class);
});

it('throws when the subject fallback weight profile belongs to a different scheme', function () {
    $schemeA = phase0Scheme(['is_default' => true]);
    $schemeB = phase0Scheme();
    $profileB = WeightProfile::create(['grading_scheme_id' => $schemeB->id, 'name' => 'Profile B']);
    $offering = phase0Offering(['grading_scheme_id' => $schemeA->id]);
    $offering->subject->update(['weight_profile_id' => $profileB->id]);

    expect(fn () => $offering->refresh()->effectiveWeightProfile())
        ->toThrow(RuntimeException::class);
});

it('returns the weight profile when its scheme matches', function () {
    $scheme = phase0Scheme(['is_default' => true]);
    $profile = WeightProfile::create(['grading_scheme_id' => $scheme->id, 'name' => 'Profile A']);
    $offering = phase0Offering([
        'grading_scheme_id' => $scheme->id,
        'weight_profile_id' => $profile->id,
    ]);

    expect($offering->refresh()->effectiveWeightProfile()->id)->toBe($profile->id);
});

it('still throws when there is no weight profile at all', function () {
    $scheme = phase0Scheme(['is_default' => true]);
    $offering = phase0Offering(['grading_scheme_id' => $scheme->id]);

    expect(fn () => $offering->refresh()->effectiveWeightProfile())
        ->toThrow(RuntimeException::class, 'has no weight profile');
});

it('casts enrollment status to the EnrollmentStatus enum', function () {
    $offering = phase0Offering();
    $enrollment = phase0Enrollment($offering);

    expect($enrollment->status)->toBe(EnrollmentStatus::Enrolled)
        ->and(DB::table('enrollments')->where('id', $enrollment->id)->value('status'))->toBe('enrolled');
});
