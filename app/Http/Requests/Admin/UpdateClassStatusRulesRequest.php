<?php

namespace App\Http\Requests\Admin;

use App\Models\ClassOffering;
use App\Models\StatusRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateClassStatusRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classOffering = $this->route('classOffering');

        return $classOffering instanceof ClassOffering && $this->user()?->can('update', $classOffering);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'use_scheme_defaults' => ['required', 'boolean'],
            'status_rules' => ['required_unless:use_scheme_defaults,1,true', 'array', 'size:3'],
            'status_rules.*.color' => ['required', 'string', Rule::in(StatusRule::COLORS)],
            'status_rules.*.label' => ['required', 'string', 'max:255'],
            'status_rules.*.min_score' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $validator->getData();
            if (filter_var($data['use_scheme_defaults'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return;
            }

            $rows = $data['status_rules'] ?? null;
            if (! is_array($rows)) {
                return;
            }

            $colors = array_map(fn ($row) => is_array($row) ? ($row['color'] ?? null) : null, $rows);
            $sortedColors = $colors;
            $expected = StatusRule::COLORS;
            sort($sortedColors);
            sort($expected);
            if ($sortedColors !== $expected) {
                $validator->errors()->add('status_rules', 'Every status color (Green, Yellow, Red) must be present exactly once.');
            }

            $minimums = [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['min_score']) && is_numeric($row['min_score'])) {
                    $minimums[] = bcadd((string) $row['min_score'], '0', 2);
                }
            }
            if (count($minimums) !== count(array_unique($minimums))) {
                $validator->errors()->add('status_rules', 'Status color minimums must be distinct.');
            }
            if ($minimums !== [] && ! in_array('0.00', $minimums, true)) {
                $validator->errors()->add('status_rules', 'The lowest status color must start at 0.');
            }
        });
    }
}
