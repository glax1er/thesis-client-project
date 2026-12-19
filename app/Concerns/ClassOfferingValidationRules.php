<?php

namespace App\Concerns;

use App\Models\ClassOffering;
use App\Models\GradingScheme;
use App\Models\WeightProfile;
use Closure;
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
     *
     * The grading links are optional: blank scheme means "use the
     * default scheme", blank profile means "use the subject's profile".
     * When a profile is given it must belong to the effective scheme
     * (the chosen scheme, else the default) — the same match
     * ClassOffering::effectiveWeightProfile() enforces at grade time.
     * ASSUMPTION: when neither a scheme is chosen nor any default
     * scheme exists there is nothing to match against yet, so the
     * profile is allowed through and re-checked at grade time.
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
            'grading_scheme_id' => ['nullable', 'integer', 'exists:grading_schemes,id'],
            'weight_profile_id' => [
                'nullable',
                'integer',
                'exists:weight_profiles,id',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $profile = WeightProfile::find($value);

                    if ($profile === null) {
                        return; // the exists rule already reported this
                    }

                    $schemeId = $this->input('grading_scheme_id');

                    if ($schemeId === null || $schemeId === '') {
                        $schemeId = GradingScheme::query()
                            ->where('is_default', true)
                            ->value('id');
                    }

                    if ($schemeId !== null && (int) $profile->grading_scheme_id !== (int) $schemeId) {
                        $fail('The weight profile belongs to a different grading scheme than this class uses.');
                    }
                },
            ],
        ];
    }
}
