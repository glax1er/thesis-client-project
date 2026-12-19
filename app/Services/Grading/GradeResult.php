<?php

namespace App\Services\Grading;

use Illuminate\Support\Collection;

final class GradeResult
{
    public function __construct(
        public readonly ?string $initialGrade,
        public readonly ?string $totalGrade,
        public readonly bool $isComplete,
        public readonly array $breakdown,
        public readonly ?string $statusColor,
        public readonly ?string $statusLabel,
        public readonly ?string $numericEquivalent,
        public readonly ?string $descriptiveEquivalent,
        public readonly ?bool $isPassing,
        public readonly Collection $suggestedInterventions,
    ) {}
}
