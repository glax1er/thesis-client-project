<?php

use App\Exceptions\IncompleteGradesException;
use App\Models\Score;
use App\Models\User;
use App\Services\Grading\PeriodGradeService;

require_once __DIR__.'/CalculatorWorld.php';

it('persists the initial and transmuted term grade on recompute', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '70.50');

    $service = app(PeriodGradeService::class);
    $grade = $service->recompute($world['classPeriod'], $world['enrollment']);

    expect($grade->initial_grade)->toBe('70.50')
        ->and($grade->total_grade)->toBe('75.00')
        ->and($grade->status_color)->toBe('Yellow')
        ->and($grade->descriptive_equivalent)->toBe('Developing')
        ->and($grade->fresh()->is_posted)->toBeFalse();
});

it('keeps posted grades frozen when scores or rules change afterwards', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '90.00');
    $teacher = User::factory()->create();

    $service = app(PeriodGradeService::class);
    $postedCount = $service->post($world['classPeriod'], $teacher);

    expect($postedCount)->toBe(1);

    // Change a score and a rule after posting: the posted row must not move.
    $score = Score::query()->firstOrFail();
    $score->update(['raw_score' => '1000.00']);
    $world['scheme']->update(['passing_grade' => '99.00']);

    $again = $service->recompute($world['classPeriod'], $world['enrollment']);

    // 90.00 initial transmutes to 91 (band starts 88.88; 92 starts 90.06).
    expect($again->is_posted)->toBeTrue()
        ->and($again->initial_grade)->toBe('90.00')
        ->and($again->total_grade)->toBe('91.00')
        ->and($again->status_color)->toBe('Green');
});

it('refuses to post while any score is still blank', function () {
    $world = calculatorWorld();
    calculatorUniformScores($world, '90.00');
    Score::query()->first()->update(['raw_score' => null]);

    expect(fn () => app(PeriodGradeService::class)->post($world['classPeriod'], User::factory()->create()))
        ->toThrow(IncompleteGradesException::class);
});
