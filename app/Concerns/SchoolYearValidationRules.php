<?php

namespace App\Concerns;

use App\Models\SchoolYear;
use Illuminate\Validation\Rule;

trait SchoolYearValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a school year.
     * ASSUMPTION: at most one school year is current at a time; the
     * controller clears the flag on every other row in the same
     * transaction when this one is marked current. Having no current
     * school year at all is allowed (the flag is simply off everywhere).
     */
    protected function schoolYearRules(?SchoolYear $schoolYear = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(SchoolYear::class, 'name')->ignore($schoolYear?->id),
            ],
            'is_current' => ['sometimes', 'boolean'],
        ];
    }
}
