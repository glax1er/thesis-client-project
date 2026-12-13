<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SchoolYearValidationRules;
use App\Models\SchoolYear;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolYearRequest extends FormRequest
{
    use SchoolYearValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', SchoolYear::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->schoolYearRules();
    }
}
