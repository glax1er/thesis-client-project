<?php

namespace App\Http\Requests\Admin;

use App\Models\StatusRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStatusRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $scheme = $this->route('gradingScheme');

        return $scheme && $this->user()?->can('update', $scheme);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_rules' => ['required', 'array', 'min:1'],
            'status_rules.*.color' => ['required', 'string', Rule::in(StatusRule::COLORS)],
            'status_rules.*.label' => ['required', 'string', 'max:255'],
            'status_rules.*.min_score' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    /**
     * The whole set is saved at once: every canonical color exactly
     * once, distinct minimums, and the lowest minimum starting at 0
     * (decision 12: colors are decided on the transmuted grade by
     * lower-bound lookup, so a missing bottom band would strand
     * low grades).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $rows = $validator->getData()['status_rules'] ?? null;

            if (! is_array($rows)) {
                return;
            }

            $colors = array_map(
                fn ($row) => is_array($row) ? ($row['color'] ?? null) : null,
                $rows
            );

            $sortedColors = $colors;
            sort($sortedColors);
            $expected = StatusRule::COLORS;
            sort($expected);

            if ($sortedColors !== $expected) {
                $validator->errors()->add(
                    'status_rules',
                    'Every status color (Green, Yellow, Red) must be present exactly once.'
                );
            }

            $mins = [];

            foreach ($rows as $row) {
                if (is_array($row) && isset($row['min_score']) && is_numeric($row['min_score'])) {
                    $mins[] = bcadd((string) $row['min_score'], '0', 2);
                }
            }

            if (count($mins) !== count(array_unique($mins))) {
                $validator->errors()->add('status_rules', 'Status color minimums must be distinct.');
            }

            if ($mins !== [] && ! in_array('0.00', $mins, true)) {
                $validator->errors()->add('status_rules', 'The lowest status color must start at 0.');
            }
        });
    }
}
