<?php

namespace App\Concerns;

use App\Enums\YearLevel;
use App\Models\Section;
use Closure;
use Illuminate\Validation\Rule;

trait SectionValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a section.
     * ASSUMPTION: the adviser may be any existing teacher (active or
     * not) or nobody. `year_level` must be a Senior High level
     * (Grade 11 or Grade 12 — YearLevel enum, decision 11), except
     * that a section carrying a legacy value from before this
     * constraint may keep it when nothing else about the level
     * changes; switching a legacy level to another non-SHS value is
     * rejected. `strand` is free text (or null).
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
            'year_level' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($section) {
                    if (in_array($value, YearLevel::values(), true)) {
                        return;
                    }

                    // Legacy rows keep their existing level on edit.
                    if ($section !== null && $value === $section->year_level) {
                        return;
                    }

                    $fail('The year level must be Grade 11 or Grade 12.');
                },
            ],
            'strand' => ['nullable', 'string', 'max:255'],
            'adviser_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ];
    }
}
