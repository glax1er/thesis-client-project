<?php

namespace App\Concerns;

use App\Models\Student;
use App\Models\User;
use Illuminate\Validation\Rule;

trait StudentValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a student.
     * ASSUMPTION: contact_no format is free-form (schools record landlines,
     * mobiles, and guardian numbers); only presence/length are checked.
     */
    protected function studentRules(?Student $student = null): array
    {
        return [
            'student_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Student::class, 'student_no')->ignore($student?->id),
                // The student number is also the login username (decision 2),
                // so it must not collide with any other account's username.
                Rule::unique(User::class, 'username')->ignore($student?->user_id),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'string', 'max:255'],
        ];
    }
}
