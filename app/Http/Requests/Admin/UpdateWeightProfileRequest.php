<?php

namespace App\Http\Requests\Admin;

use App\Concerns\WeightProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWeightProfileRequest extends FormRequest
{
    use WeightProfileValidationRules;

    public function authorize(): bool
    {
        $weightProfile = $this->route('weightProfile');

        return $weightProfile && $this->user()?->can('update', $weightProfile);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->weightProfileRules($this->route('weightProfile'));
    }
}
