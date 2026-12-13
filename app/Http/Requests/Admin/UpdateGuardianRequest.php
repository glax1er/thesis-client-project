<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GuardianValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGuardianRequest extends FormRequest
{
    use GuardianValidationRules;

    public function authorize(): bool
    {
        $guardian = $this->route('guardian');

        return $guardian && $this->user()?->can('update', $guardian);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->guardianRules($this->route('guardian'));
    }
}
