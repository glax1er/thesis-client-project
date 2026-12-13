<?php

namespace App\Concerns;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Validation\Rule;

trait TeacherValidationRules
{
    /**
     * Rules for the fields shared by creating and editing a teacher.
     * ASSUMPTION: the employee number is required on the admin forms and is
     * the login username (lowercase), mirroring the student number pattern
     * even though the `teachers.employee_no` column allows null.
     * ASSUMPTION: contact_no format is free-form, only presence/length are
     * checked (same as students).
     */
    protected function teacherRules(?Teacher $teacher = null): array
    {
        return [
            'employee_no' => [
                'required',
                'string',
                'max:255',
                Rule::unique(Teacher::class, 'employee_no')->ignore($teacher?->id),
                // The employee number is also the login username, so it must
                // not collide with any other account's username.
                Rule::unique(User::class, 'username')->ignore($teacher?->user_id),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'string', 'max:255'],
        ];
    }
}
