<?php

namespace App\Concerns;

use App\Models\Section;
use Illuminate\Validation\Rule;

trait SectionValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a section.
     * ASSUMPTION: the adviser may be any existing teacher (active or not)
     * or nobody; `year_level` is free text (e.g. "Grade 7") because the
     * column is a nullable string with no specified set of values.
     */
    protected function sectionRules(?Section $section = null): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Section::class, 'code')->ignore($section?->id),
            ],
            'year_level' => ['nullable', 'string', 'max:255'],
            'adviser_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ];
    }
}
