<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradingPeriodValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGradingPeriodRequest extends FormRequest
{
    use GradingPeriodValidationRules;

    public function authorize(): bool
    {
        $gradingPeriod = $this->route('gradingPeriod');

        return $gradingPeriod && $this->user()?->can('update', $gradingPeriod);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradingPeriodRules($this->route('gradingPeriod'));
    }
}
