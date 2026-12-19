<?php

namespace App\Http\Requests\Admin;

use App\Concerns\WeightProfileValidationRules;
use App\Models\WeightProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWeightProfileRequest extends FormRequest
{
    use WeightProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', WeightProfile::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->weightProfileRules();
    }
}
