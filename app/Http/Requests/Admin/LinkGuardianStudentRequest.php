<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LinkGuardianStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $guardian = $this->route('guardian');

        return $guardian && $this->user()?->can('attachStudent', $guardian);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            // ASSUMPTION: relationship is free text (Mother, Father, Aunt,
            // Guardian, ...), matching the nullable pivot column; no fixed
            // list was specified.
            'relationship' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $guardian = $this->route('guardian');
            $studentId = $this->input('student_id');

            // The pivot primary key is (guardian_id, student_id): linking the
            // same student twice is a validation error, not a silent overwrite.
            if ($guardian && $studentId && ! $validator->errors()->has('student_id')
                && $guardian->students()->where('students.id', $studentId)->exists()) {
                $validator->errors()->add('student_id', __('This student is already linked to this guardian.'));
            }
        });
    }
}
