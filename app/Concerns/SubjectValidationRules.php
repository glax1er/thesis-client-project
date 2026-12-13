<?php

namespace App\Concerns;

use App\Models\Subject;
use Illuminate\Validation\Rule;

trait SubjectValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a subject.
     * Note: `is_active` and `weight_profile_id` are deliberately NOT
     * accepted from the profile form. Active state changes only through
     * the dedicated deactivate/reactivate actions; the weight profile
     * link arrives with the Phase 2 grading-rule settings.
     */
    protected function subjectRules(?Subject $subject = null): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Subject::class, 'code')->ignore($subject?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
