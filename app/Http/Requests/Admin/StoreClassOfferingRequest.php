<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ClassOfferingValidationRules;
use App\Models\ClassOffering;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreClassOfferingRequest extends FormRequest
{
    use ClassOfferingValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', ClassOffering::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->classOfferingRules();
    }
}
