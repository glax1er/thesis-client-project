<?php

namespace App\Concerns;

use App\Models\GradeComponent;
use Illuminate\Validation\Rule;

trait GradeComponentValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a grade component.
     * The code is unique within its grading scheme (mirrors the DB
     * unique constraint) and capped at 10 characters like the column.
     */
    protected function gradeComponentRules(?GradeComponent $gradeComponent = null): array
    {
        return [
            'grading_scheme_id' => ['required', 'integer', 'exists:grading_schemes,id'],
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique(GradeComponent::class, 'code')->ignore($gradeComponent?->id)
                    ->where('grading_scheme_id', $this->input('grading_scheme_id')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sequence' => ['required', 'integer', 'min:1'],
        ];
    }
}
