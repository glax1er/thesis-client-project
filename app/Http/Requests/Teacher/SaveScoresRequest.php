<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveScoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        $offering = $this->route('classOffering');

        return $offering && $this->user()?->can('teach', $offering);
    }

    public function rules(): array
    {
        return [
            'cells' => ['required', 'array', 'min:1', 'max:2000'],
            'cells.*.assessment_item_id' => ['required', 'integer'],
            'cells.*.enrollment_id' => ['required', 'integer'],
            'cells.*.raw_score' => ['nullable', 'numeric', 'between:0,9999.99', 'decimal:0,2'],
            'cells.*.is_missing' => ['required', 'boolean'],
        ];
    }
}