<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SemesterValidationRules;
use App\Models\Semester;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSemesterRequest extends FormRequest
{
    use SemesterValidationRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Semester::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->semesterRules();
    }
}
