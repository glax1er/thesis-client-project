<?php

namespace App\Http\Requests\Admin;

use App\Concerns\StudentValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    use StudentValidationRules;

    public function authorize(): bool
    {
        $student = $this->route('student');

        return $student && $this->user()?->can('update', $student);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->studentRules($this->route('student'));
    }
}
