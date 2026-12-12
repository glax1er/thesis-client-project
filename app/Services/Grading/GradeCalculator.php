<?php

namespace App\Services\Grading;

use App\Models\ClassPeriod;
use App\Models\Enrollment;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class GradeCalculator
{
    public function calculate(ClassPeriod $classPeriod, Enrollment $enrollment): GradeResult
    {
        $offering = $classPeriod->classOffering()->firstOrFail();

        if ((int) $enrollment->section_id !== (int) $offering->section_id
            || (int) $enrollment->semester_id !== (int) $offering->semester_id) {
            throw new InvalidArgumentException('This student is not enrolled in this class.');
        }

        $scheme = $offering->effectiveScheme();
        $profile = $offering->effectiveWeightProfile();
        $places = (int) $scheme->decimal_places;

        $items = $classPeriod->assessmentItems()
            ->with(['scores' => fn ($query) => $query->where('enrollment_id', $enrollment->id)])
            ->get();

        $rows = $profile->components
            ->sortBy('sequence')
            ->map(fn ($component) => $this->componentRow(
                $component,
                $items->where('grade_component_id', $component->id)
            ))
            ->values();

        $isComplete = $rows->isNotEmpty()
            && $rows->every(fn ($row) => $row['percent'] !== null && $row['pending'] === 0);

        $total = $this->weightedTotal($rows);

        if ($total === null) {
            return new GradeResult(null, false, $rows->all(), null, null, null, null, null, collect());
        }

        $total = $this->round($total, $places);

        $statusRule = $this->pickRow($offering->effectiveStatusRules(), $total);
        $scaleRow = $this->pickRow($scheme->scaleRows, $total);

        $suggested = $statusRule
            ? ($scheme->statusRules()->where('color', $statusRule->color)->first()?->interventionTypes ?? collect())
            : collect();

        return new GradeResult(
            totalGrade: $total,
            isComplete: $isComplete,
            breakdown: $rows->all(),
            statusColor: $statusRule?->color,
            statusLabel: $statusRule?->label,
            numericEquivalent: $scaleRow?->numeric_equivalent,
            descriptiveEquivalent: $scaleRow?->descriptive_equivalent,
            isPassing: $scaleRow?->is_passing,
            suggestedInterventions: $suggested,
        );
    }

    private function componentRow($component, Collection $items): array
    {
        $earned = '0';
        $possible = '0';
        $counted = 0;
        $pending = 0;

        foreach ($items as $item) {
            $score = $item->scores->first();

            if ($item->max_score === null) {
                $pending++;
            } elseif ($score?->is_missing) {
                $possible = bcadd($possible, $item->max_score, 6);
                $counted++;
            } elseif ($score?->raw_score === null) {
                $pending++;
            } else {
                $earned = bcadd($earned, $score->raw_score, 6);
                $possible = bcadd($possible, $item->max_score, 6);
                $counted++;
            }
        }

        $percent = bccomp($possible, '0', 6) > 0
            ? bcmul(bcdiv($earned, $possible, 8), '100', 4)
            : null;

        return [
            'code' => $component->code,
            'name' => $component->name,
            'weight' => $component->pivot->weight,
            'percent' => $percent,
            'counted' => $counted,
            'pending' => $pending,
        ];
    }

    private function weightedTotal(Collection $rows): ?string
    {
        $points = '0';
        $weights = '0';

        foreach ($rows->whereNotNull('percent') as $row) {
            $points = bcadd($points, bcmul($row['percent'], $row['weight'], 6), 6);
            $weights = bcadd($weights, $row['weight'], 6);
        }

        return bccomp($weights, '0', 6) > 0 ? bcdiv($points, $weights, 6) : null;
    }

    private function round(string $value, int $places): string
    {
        $half = '0.'.str_repeat('0', $places).'5';

        return bcadd(bcadd($value, $half, 6), '0', $places);
    }

    private function pickRow(Collection $rows, string $grade)
    {
        return $rows
            ->filter(fn ($row) => bccomp($row->min_score, $grade, 2) <= 0)
            ->sortByDesc('min_score')
            ->first();
    }
}