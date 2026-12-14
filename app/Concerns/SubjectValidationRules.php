<?php

namespace App\Concerns;

use App\Models\Subject;
use Illuminate\Validation\Rule;

trait SubjectValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a subject.
     * Note: `is_active` is deliberately NOT accepted from the profile
     * form — active state changes only through the dedicated
     * deactivate/reactivate actions. `weight_profile_id` is the
     * subject's default weight profile (Phase 2a); class offerings
     * may override it, and the scheme coherence of the *effective*
     * profile is checked on the offering, not here, because a
     * subject has no grading scheme of its own.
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
            'weight_profile_id' => ['nullable', 'integer', 'exists:weight_profiles,id'],
        ];
    }
}
