<?php

namespace App\Concerns;

use App\Models\GradingScheme;
use Illuminate\Validation\Rule;

trait GradingSchemeValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a grading scheme.
     * ASSUMPTION: `passing_grade` is in percentage units (the same units
     * as the computed total grade), so it must sit between 0 and 100, and
     * `decimal_places` is limited to 0-4. At most one scheme may be the
     * default; the controller clears the flag on every other scheme in
     * the same transaction when this one is marked default (mirrors
     * school years). Having no default scheme is allowed for now.
     */
    protected function gradingSchemeRules(?GradingScheme $gradingScheme = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(GradingScheme::class, 'name')->ignore($gradingScheme?->id),
            ],
            'passing_grade' => ['required', 'numeric', 'min:0', 'max:100'],
            'decimal_places' => ['required', 'integer', 'min:0', 'max:4'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
