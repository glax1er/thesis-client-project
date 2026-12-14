<?php

namespace App\Http\Requests\Admin;

use App\Models\InterventionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterventionTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $interventionType = $this->route('interventionType');

        return $interventionType && $this->user()?->can('update', $interventionType);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(InterventionType::class, 'name')->ignore($this->route('interventionType')?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
