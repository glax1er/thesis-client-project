<?php

use App\Models\AssessmentItem;
use App\Models\Score;
use App\Services\Grading\GradeCalculator;

require_once __DIR__.'/CalculatorWorld.php';

it('transmutes the worked initial grades and decides color and passing on the transmuted grade', function (string $percent, string $expectedTerm, string $expectedColor, bool $expectedPassing, string $expectedDescriptor) {
    $world = calculatorWorld();
    calculatorUniformScores($world, $percent);

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->initialGrade)->toBe($percent)
        ->and(bccomp((string) $result->totalGrade, $expectedTerm, 2))->toBe(0)
        ->and($result->statusColor)->toBe($expectedColor)
        ->and($result->isPassing)->toBe($expectedPassing)
        ->and($result->descriptiveEquivalent)->toBe($expectedDescriptor)
        ->and($result->isComplete)->toBeTrue();
})->with([
    '84.38 -> 87 Green' => ['84.38', '87', 'Green', true, 'Proficient'],
    '81.00 -> 84 Yellow' => ['81.00', '84', 'Yellow', true, 'Developing'],
    // 70.50 initial would be Red on the initial grade; transmuted 75 is Yellow and passing.
    '70.50 -> 75 Yellow (color decided on transmuted)' => ['70.50', '75', 'Yellow', true, 'Developing'],
]);

it('weights components with bcmath before transmuting (82.50 example)', function () {
    $world = calculatorWorld();
    calculatorScore($world, 'WW', '80.00');   // 25% -> 20.00
    calculatorScore($world, 'PT', '90.00');   // 50% -> 45.00
    calculatorScore($world, 'EX', '70.00');   // 25% -> 17.50

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->initialGrade)->toBe('82.50')
        ->and(bccomp((string) $result->totalGrade, '85', 2))->toBe(0)
        ->and($result->statusColor)->toBe('Green');
});

it('skips transmutation when the scheme does not use it (zero-based rounding)', function () {
    $world = calculatorWorld(usesTransmutation: false);
    calculatorUniformScores($world, '70.50');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    // Nearest whole number, half up: 70.50 -> 71 (below passing, Red).
    expect(bccomp((string) $result->totalGrade, '71', 2))->toBe(0)
        ->and($result->statusColor)->toBe('Red')
        ->and($result->isPassing)->toBeFalse()
        ->and($result->descriptiveEquivalent)->toBe('Beginning');
});

it('counts a missing score as zero in the initial grade', function () {
    $world = calculatorWorld();
    calculatorScore($world, 'WW', '0.00', missing: true);
    calculatorScore($world, 'PT', '100.00');
    calculatorScore($world, 'EX', '100.00');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    // 0*25 + 100*50 + 100*25 weighted / 100 = 75.00 initial -> 79 transmuted.
    expect($result->initialGrade)->toBe('75.00')
        ->and(bccomp((string) $result->totalGrade, '79', 2))->toBe(0);
});

it('treats a blank score as pending: incomplete, and excluded from the weighted average', function () {
    $world = calculatorWorld();

    $item = AssessmentItem::create([
        'class_period_id' => $world['classPeriod']->id,
        'grade_component_id' => $world['components']['WW']->id,
        'title' => 'WW pending',
        'max_score' => '10000.00',
        'sequence' => 1,
    ]);
    Score::create([
        'assessment_item_id' => $item->id,
        'enrollment_id' => $world['enrollment']->id,
        'raw_score' => null,
        'is_missing' => false,
    ]);
    calculatorScore($world, 'PT', '100.00');
    calculatorScore($world, 'EX', '100.00');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->isComplete)->toBeFalse()
        ->and($result->initialGrade)->toBe('100.00')
        ->and(bccomp((string) $result->totalGrade, '100', 2))->toBe(0);
});

it('returns null grades when nothing is counted yet', function () {
    $world = calculatorWorld();

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->totalGrade)->toBeNull()
        ->and($result->initialGrade)->toBeNull()
        ->and($result->isComplete)->toBeFalse();
});

it('ignores components the profile does not list (deliberately flexible worksheet input)', function () {
    $world = calculatorWorld(weights: ['WW' => '40', 'PT' => '60']);
    calculatorScore($world, 'WW', '80.00');
    calculatorScore($world, 'PT', '80.00');
    calculatorScore($world, 'EX', '10.00'); // not in the profile: must not affect the grade

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->initialGrade)->toBe('80.00')
        ->and($result->breakdown)->toHaveCount(2)
        ->and(bccomp((string) $result->totalGrade, '80', 2))->toBe(0);
});

it('returns a null descriptor when the scheme has no descriptor rows', function () {
    $world = calculatorWorld(descriptors: false);
    calculatorUniformScores($world, '91.00');

    $result = app(GradeCalculator::class)->calculate($world['classPeriod'], $world['enrollment']);

    expect($result->descriptiveEquivalent)->toBeNull()
        ->and(bccomp((string) $result->totalGrade, '92', 2))->toBe(0);
});
