<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class SaveAssessmentColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        $offering = $this->route('classOffering');

        return $offering && $this->user()?->can('teach', $offering);
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            'grade_component_id' => $creating ? ['required', 'integer'] : ['prohibited'],
            'title' => $creating ? ['nullable', 'string', 'max:100'] : ['required', 'string', 'max:100'],
            'given_on' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'lte:9999.99', 'decimal:0,2'],
        ];
    }
}
