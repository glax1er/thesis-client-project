<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradingSchemeValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGradingSchemeRequest extends FormRequest
{
    use GradingSchemeValidationRules;

    public function authorize(): bool
    {
        $gradingScheme = $this->route('gradingScheme');

        return $gradingScheme && $this->user()?->can('update', $gradingScheme);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradingSchemeRules($this->route('gradingScheme'));
    }
}
