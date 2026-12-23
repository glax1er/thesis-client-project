<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('teach', $this->route('classOffering')) ?? false;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'rows' => ['required', 'array'],
            'rows.*' => ['required', 'array:enrollment_id,status,remarks'],
            'rows.*.enrollment_id' => ['required', 'integer', 'distinct'],
            'rows.*.status' => ['present', 'nullable', Rule::enum(AttendanceStatus::class)],
            'rows.*.remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $offering = $this->route('classOffering');
            if (! $offering instanceof ClassOffering) {
                return;
            }
            $rows = $this->input('rows');

            if (! is_array($rows)) {
                return;
            }

            $enrollments = Enrollment::query()->with('student')
                ->whereIn('id', collect($rows)->pluck('enrollment_id')->filter(fn ($id) => is_numeric($id)))
                ->get()
                ->keyBy('id');

            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $enrollment = $enrollments->get((int) ($row['enrollment_id'] ?? 0));
                if (! $enrollment || (int) $enrollment->section_id !== (int) $offering->section_id
                    || (int) $enrollment->semester_id !== (int) $offering->semester_id
                    || $enrollment->status !== EnrollmentStatus::Enrolled || ! $enrollment->student->is_active) {
                    $validator->errors()->add("rows.{$index}.enrollment_id", 'Choose an active student enrolled in this class.');
                }
            }
        }];
    }
}
