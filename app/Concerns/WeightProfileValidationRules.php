<?php

namespace App\Concerns;

use App\Models\GradeComponent;
use App\Models\GradingScheme;
use App\Models\WeightProfile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait WeightProfileValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a weight profile.
     * The form shows one weight input per component of the selected
     * scheme; rows left blank mean "this component is not in the
     * profile" and are dropped by the controller.
     *
     * The cross-field checks (same-scheme components, no duplicates,
     * weights totaling exactly 100 — decisions 5 and 9) run in
     * withValidator() below, because they span rows and tables the DB
     * cannot check. The total uses bcmath so 33.33 + 33.33 + 33.34
     * is exactly 100.00, and weights are limited to 2 decimal places
     * so the stored decimals always match the validated sum.
     */
    protected function weightProfileRules(?WeightProfile $weightProfile = null): array
    {
        // Decision 13: a locked profile (posted grades use it) may
        // only be renamed. Scheme and items stay optional here so a
        // rename-only submit passes; withValidator() below rejects
        // any submitted scheme/weight change on a locked profile.
        // ASSUMPTION: renaming a locked profile is allowed (only its
        // scheme and weights are frozen) — docs/open-questions.md.
        if ($weightProfile !== null && $weightProfile->isLocked()) {
            return [
                'grading_scheme_id' => ['nullable', 'integer', 'exists:grading_schemes,id'],
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique(WeightProfile::class, 'name')->ignore($weightProfile->id)
                        ->where('grading_scheme_id', $this->input('grading_scheme_id') ?? $weightProfile->grading_scheme_id),
                ],
                'items' => ['nullable', 'array'],
                'items.*.grade_component_id' => ['nullable', 'integer', 'exists:grade_components,id'],
                'items.*.weight' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
            ];
        }

        return [
            'grading_scheme_id' => ['required', 'integer', 'exists:grading_schemes,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(WeightProfile::class, 'name')->ignore($weightProfile?->id)
                    ->where('grading_scheme_id', $this->input('grading_scheme_id')),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grade_component_id' => ['required', 'integer', 'exists:grade_components,id'],
            'items.*.weight' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Locked profiles (decision 13): reject any scheme or
            // weight change; renames pass through. This is the actual
            // enforcement — the read-only form is only a courtesy.
            $profile = $this->route('weightProfile');

            if ($profile instanceof WeightProfile && $profile->isLocked()) {
                $data = $validator->getData();

                if (isset($data['grading_scheme_id'])
                    && (int) $data['grading_scheme_id'] !== (int) $profile->grading_scheme_id) {
                    $validator->errors()->add(
                        'grading_scheme_id',
                        'This profile is locked because posted grades use it. Copy it to change its scheme or weights.'
                    );
                }

                if (isset($data['items']) && is_array($data['items'])
                    && $this->normalizedWeights($data['items']) !== $this->normalizedWeights($profile->components->map(fn ($c) => [
                        'grade_component_id' => $c->id,
                        'weight' => $c->pivot->weight,
                    ])->all())) {
                    $validator->errors()->add(
                        'items',
                        'This profile is locked because posted grades use it. Copy it to change its scheme or weights.'
                    );
                }

                return;
            }
            // getData(), not validated(): validated() throws when the
            // basic rules already failed, and this callback must still
            // run (and no-op) in that case.
            $data = $validator->getData();

            // Only run the cross checks when the inputs they reason
            // about passed the basic rules; otherwise the basic errors
            // already tell the admin what to fix.
            if (! isset($data['grading_scheme_id'], $data['items']) || ! is_array($data['items'])) {
                return;
            }

            $schemeId = (int) $data['grading_scheme_id'];

            if (GradingScheme::whereKey($schemeId)->doesntExist()) {
                return;
            }

            $weighted = [];

            foreach ($data['items'] as $index => $item) {
                $weight = $item['weight'] ?? null;

                if ($weight !== null && ! is_numeric($weight)) {
                    return; // basic rules already reported this weight
                }

                if ($weight !== null) {
                    $weighted[(int) $index] = $item;
                }
            }

            if ($weighted === []) {
                $validator->errors()->add('items', 'At least one component must have a weight.');

                return;
            }

            $componentIds = array_map(
                fn (array $item) => (int) ($item['grade_component_id'] ?? 0),
                $weighted
            );

            if (in_array(0, $componentIds, true)
                || GradeComponent::whereKey($componentIds)->count() !== count(array_unique($componentIds))) {
                return; // nonexistent ids already reported by the exists rule
            }

            $components = GradeComponent::whereKey($componentIds)
                ->get()
                ->keyBy('id');

            $seen = [];
            $total = '0.00';

            foreach ($weighted as $index => $item) {
                $componentId = (int) $item['grade_component_id'];

                if (isset($seen[$componentId])) {
                    $validator->errors()->add(
                        "items.{$index}.grade_component_id",
                        'This component appears more than once in the profile.'
                    );
                }
                $seen[$componentId] = true;

                if ((int) $components[$componentId]->grading_scheme_id !== $schemeId) {
                    $validator->errors()->add(
                        "items.{$index}.grade_component_id",
                        'This component belongs to a different grading scheme.'
                    );
                }

                $total = bcadd($total, (string) $item['weight'], 2);
            }

            if (bccomp($total, '100.00', 2) !== 0) {
                $validator->errors()->add('items', 'The weights must total 100.');
            }
        });
    }

    /**
     * Weighted rows as a sorted component-id => weight map, for
     * equality comparison against the stored pivot rows (lock check).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, string>
     */
    private function normalizedWeights(array $items): array
    {
        $weights = [];

        foreach ($items as $item) {
            if (is_array($item) && ($item['weight'] ?? null) !== null && is_numeric($item['weight'])) {
                $weights[(int) $item['grade_component_id']] = bcadd((string) $item['weight'], '0', 2);
            }
        }

        ksort($weights);

        return $weights;
    }
}
