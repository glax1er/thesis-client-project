<?php

namespace App\Concerns;

use App\Models\Semester;
use Illuminate\Validation\Rule;

trait SemesterValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a semester.
     * ASSUMPTION: `is_current` is scoped per school year — a semester is
     * "the current one" within its own school year. The controller clears
     * the flag on the year's other semesters in the same transaction when
     * this one is marked current.
     */
    protected function semesterRules(?Semester $semester = null): array
    {
        return [
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                // Unique within the chosen school year (DB constraint mirrors this).
                Rule::unique(Semester::class, 'name')->ignore($semester?->id)
                    ->where('school_year_id', $this->input('school_year_id')),
            ],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ];
    }
}
