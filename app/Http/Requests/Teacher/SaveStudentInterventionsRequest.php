<?php

namespace App\Http\Requests\Teacher;

use App\Models\ClassOffering;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveStudentInterventionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $classOffering = $this->route('classOffering');

        return $classOffering instanceof ClassOffering && $this->user()?->can('teach', $classOffering);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'period_grade_id' => ['required', 'integer', 'exists:period_grades,id'],
            'items' => ['present', 'array', 'max:30'],
            'items.*.intervention_type_id' => ['required', 'integer', 'distinct', 'exists:intervention_types,id'],
            'items.*.remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
