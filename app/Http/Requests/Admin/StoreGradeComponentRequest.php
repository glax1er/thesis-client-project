<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradeComponentValidationRules;
use App\Models\GradeComponent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradeComponentRequest extends FormRequest
{
    use GradeComponentValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', GradeComponent::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradeComponentRules();
    }
}
