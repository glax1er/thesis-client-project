<?php

namespace App\Concerns;

use App\Models\Enrollment;
use Illuminate\Validation\Rule;

trait EnrollmentValidationRules
{
    /**
     * Rules for the fields shared by creating and editing an enrollment.
     * Note: `status` is deliberately NOT an accepted field — the only
     * status is `enrolled` (see EnrollmentStatus), and the controller
     * always sets it. A student has at most one enrollment per semester
     * (DB unique constraint mirrors this), in any section.
     */
    protected function enrollmentRules(?Enrollment $enrollment = null): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique(Enrollment::class, 'student_id')->ignore($enrollment?->id)
                    ->where('semester_id', $this->input('semester_id')),
            ],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        ];
    }
}
