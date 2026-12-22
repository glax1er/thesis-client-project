<?php

namespace App\Services\Portals;

use App\Enums\EnrollmentStatus;
use App\Models\Guardian;
use App\Models\PeriodGrade;
use App\Models\Student;
use App\Models\Enrollment;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;

class ReadOnlyGradePortalService
{
    /** @return array{student: array{id: int, student_no: string, name: string}, classes: array<int, array<string, mixed>>} */
    public function forStudent(Student $student): array
    {
        return [
            'student' => $this->studentIdentity($student),
            'classes' => $this->classesFor($student),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function attendanceForStudent(Student $student, Carbon $month, AttendanceService $attendance): array
    {
        return $student->enrollments()
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->get()
            ->flatMap(fn (Enrollment $enrollment) => $attendance->studentMonthSummary($enrollment, $month))
            ->unique('class_offering_id')
            ->values()
            ->all();
    }

    /** @return array<int, array{id: int, student_no: string, name: string, classes: array<int, array<string, mixed>>}> */
    public function forGuardian(Guardian $guardian): array
    {
        return $guardian->students()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student) => $this->studentIdentity($student) + ['classes' => $this->classesFor($student)])
            ->values()
            ->all();
    }

    /** @return array<int, array{id: int, student_no: string, name: string, attendance: array<int, array<string, mixed>>}> */
    public function attendanceForGuardian(Guardian $guardian, Carbon $month, AttendanceService $attendance): array
    {
        return $guardian->students()
            ->where('students.is_active', true)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student) => $this->studentIdentity($student) + [
                'attendance' => $this->attendanceForStudent($student, $month, $attendance),
            ])
            ->values()
            ->all();
    }

    /** @return array{id: int, student_no: string, name: string} */
    private function studentIdentity(Student $student): array
    {
        return [
            'id' => $student->id,
            'student_no' => $student->student_no,
            'name' => trim($student->first_name.' '.$student->last_name),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function classesFor(Student $student): array
    {
        $enrollments = $student->enrollments()
            ->where('status', EnrollmentStatus::Enrolled)
            ->with('semester.schoolYear')
            ->get();
        $classes = collect();

        foreach ($enrollments as $enrollment) {
            $grades = PeriodGrade::query()
                ->where('enrollment_id', $enrollment->id)
                ->where('is_posted', true)
                // ASSUMPTION: portal users see a term only after admin approval.
                ->whereHas('classPeriod', fn ($query) => $query
                    ->where('status', 'approved')
                    ->whereHas('classOffering', fn ($offering) => $offering
                        ->where('section_id', $enrollment->section_id)
                        ->where('semester_id', $enrollment->semester_id)))
                ->with([
                    'classPeriod.gradingPeriod',
                    'classPeriod.classOffering.subject',
                    'classPeriod.classOffering.section',
                ])
                ->get();

            foreach ($grades->groupBy(fn (PeriodGrade $grade) => $grade->classPeriod->class_offering_id) as $offeringGrades) {
                /** @var PeriodGrade $firstGrade */
                $firstGrade = $offeringGrades->first();
                $offering = $firstGrade->classPeriod->classOffering;
                $classes->push([
                    'id' => $offering->id,
                    'subject' => $offering->subject->title,
                    'section' => $offering->section->code,
                    'semester' => $enrollment->semester->name,
                    'school_year' => $enrollment->semester->schoolYear->name,
                    'terms' => $offeringGrades
                        ->sortBy(fn (PeriodGrade $grade) => $grade->classPeriod->gradingPeriod->sequence)
                        ->map(fn (PeriodGrade $grade) => [
                            'term' => $grade->classPeriod->gradingPeriod->name,
                            'grade' => $grade->total_grade,
                            'status_label' => $grade->status_label,
                            'status_color' => $grade->status_color,
                            'approved_at' => $grade->classPeriod->approved_at?->toDateString(),
                        ])
                        ->values()
                        ->all(),
                ]);
            }
        }

        return $classes->sortBy(fn (array $class) => $class['subject'].' '.$class['section'])->values()->all();
    }
}
