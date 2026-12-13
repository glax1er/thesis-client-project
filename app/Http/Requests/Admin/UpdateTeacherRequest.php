<?php

namespace App\Http\Requests\Admin;

use App\Concerns\TeacherValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeacherRequest extends FormRequest
{
    use TeacherValidationRules;

    public function authorize(): bool
    {
        $teacher = $this->route('teacher');

        return $teacher && $this->user()?->can('update', $teacher);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->teacherRules($this->route('teacher'));
    }
}
