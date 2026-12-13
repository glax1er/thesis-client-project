<?php

namespace App\Concerns;

use App\Models\ClassOffering;
use Illuminate\Validation\Rule;

trait ClassOfferingValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a class offering.
     * ASSUMPTION: the teacher may be any existing teacher (active or not)
     * or nobody yet (the column is nullable), mirroring the section
     * adviser rule. The create form only offers active subjects, but any
     * existing subject validates so an offering whose subject was later
     * deactivated stays editable (decision 9-style PHP-side validation).
     * ASSUMPTION: grading_scheme_id / weight_profile_id are not on this
     * form yet — they arrive with the Phase 2 grading-rule settings.
     */
    protected function classOfferingRules(?ClassOffering $classOffering = null): array
    {
        return [
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'subject_id' => [
                'required',
                'integer',
                'exists:subjects,id',
                // One offering per (semester, section, subject) — the DB
                // unique constraint mirrors this.
                Rule::unique(ClassOffering::class, 'subject_id')->ignore($classOffering?->id)
                    ->where('semester_id', $this->input('semester_id'))
                    ->where('section_id', $this->input('section_id')),
            ],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'room' => ['nullable', 'string', 'max:255'],
        ];
    }
}
