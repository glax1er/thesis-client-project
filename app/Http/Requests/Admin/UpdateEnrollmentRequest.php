<?php

namespace App\Http\Requests\Admin;

use App\Concerns\EnrollmentValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEnrollmentRequest extends FormRequest
{
    use EnrollmentValidationRules;

    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $enrollment && $this->user()?->can('update', $enrollment);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->enrollmentRules($this->route('enrollment'));
    }
}
