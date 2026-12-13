<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SchoolYearValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolYearRequest extends FormRequest
{
    use SchoolYearValidationRules;

    public function authorize(): bool
    {
        $schoolYear = $this->route('schoolYear');

        return $schoolYear && $this->user()?->can('update', $schoolYear);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->schoolYearRules($this->route('schoolYear'));
    }
}
