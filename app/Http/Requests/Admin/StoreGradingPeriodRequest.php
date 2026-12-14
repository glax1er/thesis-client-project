<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GradingPeriodValidationRules;
use App\Models\GradingPeriod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradingPeriodRequest extends FormRequest
{
    use GradingPeriodValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', GradingPeriod::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->gradingPeriodRules();
    }
}
