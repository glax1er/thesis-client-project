<?php

namespace App\Services\Grading;

use App\Enums\EnrollmentStatus;
use App\Models\ClassOffering;
use App\Models\PeriodGrade;

class ClassFinalGradeService
{
    public function summarize(ClassOffering $classOffering): array
    {
        $scheme = $classOffering->effectiveScheme();
        $terms = $scheme->periods()
            ->whereNull('parent_id')
            ->orderBy('sequence')
            ->get(['id', 'name']);
        $enrollments = $classOffering->enrollments()
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->with('student')
            ->get()
            ->sortBy(fn ($enrollment) => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();

        $grades = PeriodGrade::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->where('is_posted', true)
            ->whereHas('classPeriod', fn ($query) => $query
                ->where('class_offering_id', $classOffering->id)
                ->whereIn('grading_period_id', $terms->pluck('id')))
            ->with('classPeriod:id,grading_period_id')
            ->get()
            ->groupBy('enrollment_id');

        return [
            'terms' => $terms->values()->map(fn ($term) => ['id' => $term->id, 'name' => $term->name]),
            'students' => $enrollments->map(function ($enrollment) use ($grades, $terms) {
                $byTerm = ($grades->get($enrollment->id) ?? collect())
                    ->keyBy(fn (PeriodGrade $grade) => $grade->classPeriod->grading_period_id);
                $termGrades = $terms->map(fn ($term) => $byTerm->get($term->id)?->total_grade)->values();
                $available = $termGrades->filter(fn ($grade) => $grade !== null)->values();
                $isProvisional = $available->count() < $terms->count();
                $finalGrade = null;

                if ($available->isNotEmpty()) {
                    // ASSUMPTION: while terms remain unposted, the provisional average uses only posted term grades.
                    $sum = $available->reduce(fn (string $carry, string $grade) => bcadd($carry, $grade, 2), '0.00');
                    $average = bcdiv($sum, (string) $available->count(), 4);
                    $finalGrade = (int) bcadd($average, '0.5', 0);
                }

                return [
                    'enrollment_id' => $enrollment->id,
                    'student_no' => $enrollment->student->student_no,
                    'name' => $enrollment->student->last_name.', '.$enrollment->student->first_name,
                    'term_grades' => $termGrades,
                    'final_grade' => $finalGrade,
                    'is_provisional' => $isProvisional,
                ];
            })->values(),
        ];
    }
}
