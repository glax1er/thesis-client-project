<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ClassOfferingValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClassOfferingRequest extends FormRequest
{
    use ClassOfferingValidationRules;

    public function authorize(): bool
    {
        $classOffering = $this->route('classOffering');

        return $classOffering && $this->user()?->can('update', $classOffering);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->classOfferingRules($this->route('classOffering'));
    }
}
