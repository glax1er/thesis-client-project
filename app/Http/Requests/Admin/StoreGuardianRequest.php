<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GuardianValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Models\Guardian;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGuardianRequest extends FormRequest
{
    use GuardianValidationRules, PasswordValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Guardian::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->guardianRules() + [
            'password' => $this->passwordRules(),
        ];
    }
}
