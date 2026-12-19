<?php

namespace App\Http\Requests\Admin;

use App\Models\InterventionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInterventionTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', InterventionType::class) ?? false;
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
                Rule::unique(InterventionType::class, 'name'),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
