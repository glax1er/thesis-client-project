<?php

namespace App\Http\Requests\Admin;

use App\Models\GradeScaleRow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateGradeScaleRequest extends FormRequest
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
        $scheme = $this->route('gradingScheme');

        $scopedExists = function (string $type) use ($scheme) {
            return Rule::exists('grade_scale_rows', 'id')
                ->where('grading_scheme_id', $scheme->id)
                ->where('type', $type);
        };

        return [
            'uses_transmutation' => ['sometimes', 'boolean'],
            // Rows are edited in place (decision 10: no per-row
            // delete). A fully blank row is the form's "add a row"
            // line and is ignored; the cross checks below run on the
            // rows that remain.
            'transmutation_rows' => ['nullable', 'array'],
            'transmutation_rows.*.id' => ['nullable', 'integer', $scopedExists(GradeScaleRow::TYPE_TRANSMUTATION)],
            'transmutation_rows.*.min_score' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'transmutation_rows.*.numeric_equivalent' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'descriptor_rows' => ['nullable', 'array'],
            'descriptor_rows.*.id' => ['nullable', 'integer', $scopedExists(GradeScaleRow::TYPE_DESCRIPTOR)],
            'descriptor_rows.*.min_score' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'descriptor_rows.*.descriptive_equivalent' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $validator->getData();

            $this->checkRows($validator, $data['transmutation_rows'] ?? [], 'transmutation_rows', 'numeric_equivalent');
            $this->checkRows($validator, $data['descriptor_rows'] ?? [], 'descriptor_rows', 'descriptive_equivalent');
        });
    }

    /**
     * Cross-row checks for one row type: kept rows must be complete,
     * minimums must be unique within the type, and the lowest minimum
     * must start at 0 (the lookup is lower-bound only, so a gap at
     * the bottom would leave low grades unmatched).
     */
    private function checkRows(Validator $validator, mixed $rows, string $key, string $valueField): void
    {
        if (! is_array($rows)) {
            return;
        }

        $kept = [];

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $isBlank = ($row['id'] ?? null) === null
                && ($row['min_score'] ?? null) === null
                && ($row[$valueField] ?? null) === null;

            if ($isBlank) {
                continue;
            }

            if (($row['min_score'] ?? null) === null) {
                $validator->errors()->add("{$key}.{$index}.min_score", 'The minimum score is required.');
            }

            if (($row[$valueField] ?? null) === null) {
                $validator->errors()->add("{$key}.{$index}.{$valueField}", 'This field is required.');
            }

            if (($row['min_score'] ?? null) !== null && is_numeric($row['min_score'])) {
                $kept[] = bcadd((string) $row['min_score'], '0', 2);
            }
        }

        if (count($kept) !== count(array_unique($kept))) {
            $validator->errors()->add($key, 'Minimum scores must be unique within each row type.');
        }

        if ($kept !== [] && ! in_array('0.00', $kept, true)) {
            $validator->errors()->add($key, 'The lowest row must start at 0.');
        }
    }
}
