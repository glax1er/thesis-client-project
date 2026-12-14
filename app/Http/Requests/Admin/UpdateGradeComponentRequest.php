<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradeComponentValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGradeComponentRequest extends FormRequest
{
    use GradeComponentValidationRules;

    public function authorize(): bool
    {
        $gradeComponent = $this->route('gradeComponent');

        return $gradeComponent && $this->user()?->can('update', $gradeComponent);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradeComponentRules($this->route('gradeComponent'));
    }
}
