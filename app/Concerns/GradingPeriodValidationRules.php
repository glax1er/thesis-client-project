<?php

namespace App\Concerns;

use App\Models\GradingPeriod;
use Closure;

trait GradingPeriodValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a grading period.
     * A period may sit under a parent period (e.g. Prelims under a
     * semester) as long as the parent belongs to the same grading
     * scheme, and the parent may never be the period itself or one of
     * its descendants (no cycles) — decision 9-style PHP-side checks,
     * since the DB cannot express them.
     *
     * ASSUMPTION: sibling `final_weight`s are NOT required to total 100
     * yet. Periods are created one at a time, so an intermediate state
     * would constantly fail; the sum rule is revisited when Phase 3
     * aggregates child period grades into their parent. For now only
     * the 0-100 range is validated.
     */
    protected function gradingPeriodRules(?GradingPeriod $gradingPeriod = null): array
    {
        return [
            'grading_scheme_id' => ['required', 'integer', 'exists:grading_schemes,id'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:grading_periods,id',
                function (string $attribute, mixed $value, Closure $fail) use ($gradingPeriod) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $parentId = (int) $value;

                    if ($gradingPeriod !== null && $parentId === (int) $gradingPeriod->id) {
                        $fail('A period cannot be its own parent.');

                        return;
                    }

                    $parent = GradingPeriod::find($parentId);

                    if ($parent === null) {
                        return; // the exists rule already reported this
                    }

                    $schemeId = $this->input('grading_scheme_id');

                    if ($schemeId !== null && (int) $parent->grading_scheme_id !== (int) $schemeId) {
                        $fail('The parent period must belong to the selected grading scheme.');

                        return;
                    }

                    if ($gradingPeriod !== null
                        && in_array($parentId, $this->descendantPeriodIds($gradingPeriod), true)) {
                        $fail('A period cannot be placed under one of its own child periods.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'sequence' => ['required', 'integer', 'min:1'],
            'final_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /** @return int[] ids of every period nested under $period, at any depth */
    protected function descendantPeriodIds(GradingPeriod $period): array
    {
        $ids = [];
        $queue = [$period->id];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            $childIds = GradingPeriod::query()
                ->where('parent_id', $currentId)
                ->pluck('id')
                ->all();

            foreach ($childIds as $childId) {
                $ids[] = (int) $childId;
                $queue[] = (int) $childId;
            }
        }

        return $ids;
    }
}
