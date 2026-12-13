<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SemesterValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSemesterRequest extends FormRequest
{
    use SemesterValidationRules;

    public function authorize(): bool
    {
        $semester = $this->route('semester');

        return $semester && $this->user()?->can('update', $semester);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->semesterRules($this->route('semester'));
    }
}
