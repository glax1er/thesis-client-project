<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradingSchemeValidationRules;
use App\Models\GradingScheme;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradingSchemeRequest extends FormRequest
{
    use GradingSchemeValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', GradingScheme::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradingSchemeRules();
    }
}
