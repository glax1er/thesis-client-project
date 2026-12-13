<?php

namespace App\Http\Requests\Admin;

use App\Concerns\SubjectValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSubjectRequest extends FormRequest
{
    use SubjectValidationRules;

    public function authorize(): bool
    {
        $subject = $this->route('subject');

        return $subject && $this->user()?->can('update', $subject);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->subjectRules($this->route('subject'));
    }
}
