<?php

namespace App\Concerns;

use App\Models\GradeComponent;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\WeightProfile;

/**
 * Dropdown option lists for the admin grading-rule settings forms.
 * Each returns only the fields the selects need, already mapped to
 * plain arrays. Components and periods carry their scheme id so the
 * weight-profile and period forms can show only the rows belonging
 * to the scheme picked in the form.
 */
trait GradingOptions
{
    /** @return array<int, array{id: int, name: string, is_default: bool}> */
    protected function gradingSchemeOptions(): array
    {
        return GradingScheme::query()
            ->select(['id', 'name', 'is_default'])
            ->orderBy('name')
            ->get()
            ->map(fn (GradingScheme $scheme) => [
                'id' => $scheme->id,
                'name' => $scheme->name,
                'is_default' => $scheme->is_default,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, name: string, grading_scheme_id: int, scheme_name: string}> */
    protected function weightProfileOptions(): array
    {
        return WeightProfile::query()
            ->select(['id', 'grading_scheme_id', 'name'])
            ->with(['scheme:id,name'])
            ->orderBy('grading_scheme_id')
            ->orderBy('name')
            ->get()
            ->map(fn (WeightProfile $profile) => [
                'id' => $profile->id,
                'name' => $profile->name,
                'grading_scheme_id' => $profile->grading_scheme_id,
                'scheme_name' => $profile->scheme->name,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, grading_scheme_id: int, code: string, name: string, sequence: int}> */
    protected function gradeComponentOptions(): array
    {
        return GradeComponent::query()
            ->select(['id', 'grading_scheme_id', 'code', 'name', 'sequence'])
            ->orderBy('grading_scheme_id')
            ->orderBy('sequence')
            ->get()
            ->map(fn (GradeComponent $component) => [
                'id' => $component->id,
                'grading_scheme_id' => $component->grading_scheme_id,
                'code' => $component->code,
                'name' => $component->name,
                'sequence' => $component->sequence,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, grading_scheme_id: int, parent_id: int|null, name: string, sequence: int}> */
    protected function gradingPeriodOptions(): array
    {
        return GradingPeriod::query()
            ->select(['id', 'grading_scheme_id', 'parent_id', 'name', 'sequence'])
            ->orderBy('grading_scheme_id')
            ->orderBy('sequence')
            ->get()
            ->map(fn (GradingPeriod $period) => [
                'id' => $period->id,
                'grading_scheme_id' => $period->grading_scheme_id,
                'parent_id' => $period->parent_id,
                'name' => $period->name,
                'sequence' => $period->sequence,
            ])
            ->all();
    }
}
