<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\ClassPeriodStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Semester;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The teacher's home: their subject load for one semester (decision 16:
 * a teacher only ever sees class offerings assigned to them).
 */
class SubjectLoadController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $teacher = $request->user()->teacher;

        // A teacher login without a teacher profile sees an empty page,
        // never other people's classes (a null teacher_id would match
        // unassigned offerings, so we must not query with it).
        if ($teacher === null) {
            return Inertia::render('teacher/subject-load', [
                'semesters' => [],
                'selectedSemesterId' => null,
                'classes' => [],
                'hasProfile' => false,
            ]);
        }

        $semesters = Semester::query()
            ->whereIn('id', ClassOffering::query()->where('teacher_id', $teacher->id)->select('semester_id'))
            ->with('schoolYear')
            ->orderByDesc('id')
            ->get();

        $selected = $semesters->firstWhere('id', (int) $request->query('semester'))
            ?? $semesters->firstWhere('is_current', true)
            ?? $semesters->first();

        $offerings = $selected === null
            ? collect()
            : ClassOffering::query()
                ->where('teacher_id', $teacher->id)
                ->where('semester_id', $selected->id)
                ->with(['subject', 'section'])
                ->get()
                ->sortBy(fn (ClassOffering $offering) => $offering->subject->code)
                ->values();

        // ASSUMPTION (decision 18): a class offering uses all top-level
        // periods (Term 1-3) of its effective scheme.
        $defaultScheme = GradingScheme::where('is_default', true)->first();

        $schemeIds = $offerings
            ->map(fn (ClassOffering $offering) => $offering->grading_scheme_id ?? $defaultScheme?->id)
            ->filter()
            ->unique();

        $termsByScheme = GradingPeriod::query()
            ->whereIn('grading_scheme_id', $schemeIds)
            ->whereNull('parent_id')
            ->orderBy('sequence')
            ->get()
            ->groupBy('grading_scheme_id');

        $periodsByOffering = ClassPeriod::query()
            ->whereIn('class_offering_id', $offerings->pluck('id'))
            ->get()
            ->groupBy('class_offering_id');

        $studentCounts = $selected === null
            ? collect()
            : Enrollment::query()
                ->where('semester_id', $selected->id)
                ->where('status', EnrollmentStatus::Enrolled)
                ->whereIn('section_id', $offerings->pluck('section_id')->unique())
                ->whereHas('student', fn ($query) => $query->where('is_active', true))
                ->selectRaw('section_id, count(*) as total')
                ->groupBy('section_id')
                ->pluck('total', 'section_id');

        return Inertia::render('teacher/subject-load', [
            'semesters' => $semesters->map(fn (Semester $semester) => [
                'id' => $semester->id,
                'label' => $semester->schoolYear->name.' · '.$semester->name,
                'is_current' => (bool) $semester->is_current,
            ])->values(),
            'selectedSemesterId' => $selected?->id,
            'classes' => $offerings->map(function (ClassOffering $offering) use ($defaultScheme, $termsByScheme, $periodsByOffering, $studentCounts) {
                $schemeId = $offering->grading_scheme_id ?? $defaultScheme?->id;

                $statuses = ($periodsByOffering->get($offering->id) ?? collect())
                    ->mapWithKeys(fn (ClassPeriod $period) => [$period->grading_period_id => $period->status->value]);

                return [
                    'id' => $offering->id,
                    'subject_code' => $offering->subject->code,
                    'subject_title' => $offering->subject->title,
                    'section' => $offering->section->code,
                    'room' => $offering->room,
                    'student_count' => (int) ($studentCounts[$offering->section_id] ?? 0),
                    'summary_url' => route('teacher.class-summary', $offering, false),
                    'attendance_url' => route('teacher.attendance.show', $offering, false),
                    'terms' => ($schemeId === null ? collect() : ($termsByScheme->get($schemeId) ?? collect()))
                        ->map(fn (GradingPeriod $term) => [
                            'id' => $term->id,
                            'name' => $term->name,
                            'status' => $statuses->get($term->id, ClassPeriodStatus::NotStarted->value),
                        ])->values(),
                ];
            })->values(),
            'hasProfile' => true,
        ]);
    }
}
