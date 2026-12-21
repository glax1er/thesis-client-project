<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\ClassPeriodStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SaveAssessmentColumnRequest;
use App\Models\AssessmentItem;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\PeriodGrade;
use App\Models\Score;
use App\Models\WeightProfile;
use App\Services\Grading\PeriodGradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Teacher worksheet for one class and one term (decisions 15-19).
 */
class WorksheetController extends Controller
{
    public function show(ClassOffering $classOffering, GradingPeriod $gradingPeriod): Response
    {
        [$scheme, $profile] = $this->resolve($classOffering, $gradingPeriod);
        $classOffering->load(['subject', 'section', 'semester.schoolYear']);

        $header = [
            'subject' => $classOffering->subject->code.' · '.$classOffering->subject->title,
            'section' => $classOffering->section->code,
            'room' => $classOffering->room,
            'semester' => $classOffering->semester->schoolYear->name.' · '.$classOffering->semester->name,
            'term' => $gradingPeriod->name,
            'profile' => $profile?->name,
        ];

        if ($profile === null) {
            return Inertia::render('teacher/worksheet', [
                'header' => $header,
                'blocked' => 'This class has no usable weight profile. Ask the admin to set one for the subject or the class.',
            ]);
        }

        $period = ClassPeriod::firstOrCreate([
            'class_offering_id' => $classOffering->id,
            'grading_period_id' => $gradingPeriod->id,
        ])->fresh();

        $items = $period->assessmentItems()->withExists('scores')->orderBy('sequence')->get()->groupBy('grade_component_id');

        $students = Enrollment::query()
            ->where('section_id', $classOffering->section_id)
            ->where('semester_id', $classOffering->semester_id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->with('student')
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => $enrollment->student->last_name.' '.$enrollment->student->first_name)
            ->values();

        $params = [$classOffering, $gradingPeriod];

        $scores = Score::query()
            ->whereIn('assessment_item_id', $period->assessmentItems()->select('id'))
            ->get()
            ->mapWithKeys(fn (Score $score) => [
                "{$score->enrollment_id}-{$score->assessment_item_id}" => [
                    'raw_score' => $score->raw_score,
                    'is_missing' => (bool) $score->is_missing,
                ],
            ])
            ->all();

        $periodGrades = $period->periodGrades()->with('interventions.interventionType')->get();
        $results = $periodGrades->map(fn (PeriodGrade $grade) => [
            'enrollment_id' => $grade->enrollment_id,
            'initial_grade' => $grade->initial_grade,
            'term_grade' => $grade->total_grade,
            'status_color' => $grade->status_color,
            'status_label' => $grade->status_label,
            'is_complete' => $this->isComplete($grade),
        ])->values();
        $statusActions = $scheme->statusRules()
            ->with(['interventionTypes' => fn ($query) => $query->where('is_active', true)])
            ->get()
            ->keyBy('color');
        $interventions = $periodGrades->mapWithKeys(fn (PeriodGrade $grade) => [
            $grade->enrollment_id => [
                'period_grade_id' => $grade->id,
                'suggestions' => ($statusActions->get($grade->status_color)?->interventionTypes ?? collect())
                    ->map(fn ($type) => ['id' => $type->id, 'name' => $type->name])
                    ->values(),
                'selected' => $grade->interventions->map(fn ($intervention) => [
                    'intervention_type_id' => $intervention->intervention_type_id,
                    'name' => $intervention->interventionType->name,
                    'remarks' => $intervention->remarks,
                ])->values(),
            ],
        ]);

        return Inertia::render('teacher/worksheet', [
            'header' => $header,
            'blocked' => null,
            'period' => ['status' => $period->status->value, 'editable' => $period->status->isEditable()],
            'storeColumnUrl' => route('teacher.worksheet.columns.store', $params, false),
            'saveScoresUrl' => route('teacher.worksheet.scores.store', $params, false),
            'postUrl' => route('teacher.worksheet.post', $params, false),
            'interventionSaveUrl' => route('teacher.worksheet.interventions.store', $params, false),
            'interventionsEditable' => $period->status !== ClassPeriodStatus::Approved,
            'scores' => $scores,
            'results' => $results,
            'interventions' => $interventions,
            'components' => $profile->components->sortBy('sequence')->values()->map(fn ($component) => [
                'id' => $component->id,
                'code' => $component->code,
                'name' => $component->name,
                'weight' => (float) $component->pivot->weight,
                'columns' => ($items->get($component->id) ?? collect())->map(fn (AssessmentItem $item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'given_on' => $item->given_on?->toDateString(),
                    'max_score' => $item->max_score,
                    'has_scores' => (bool) $item->scores_exists,
                    'url' => route('teacher.worksheet.columns.update', [...$params, $item], false),
                ])->values(),
            ]),
            'students' => $students->map(fn (Enrollment $enrollment) => [
                'enrollment_id' => $enrollment->id,
                'student_no' => $enrollment->student->student_no,
                'name' => $enrollment->student->last_name.', '.$enrollment->student->first_name,
            ]),
        ]);
    }

    public function storeColumn(SaveAssessmentColumnRequest $request, ClassOffering $classOffering, GradingPeriod $gradingPeriod): RedirectResponse
    {
        [$period, $profile] = $this->editablePeriod($classOffering, $gradingPeriod);
        $data = $request->validated();

        $component = $profile->components->firstWhere('id', (int) $data['grade_component_id']);

        if ($component === null) {
            throw ValidationException::withMessages([
                'grade_component_id' => 'That component is not part of this class\'s weight profile.',
            ]);
        }

        if ($period->assessmentItems()->where('grade_component_id', $component->id)->count() >= 30) {
            throw ValidationException::withMessages(['grade_component_id' => 'A component can have at most 30 columns.']);
        }

        DB::transaction(function () use ($period, $component, $data) {
            $sequence = (int) $period->assessmentItems()->where('grade_component_id', $component->id)->max('sequence') + 1;

            $period->assessmentItems()->create([
                'grade_component_id' => $component->id,
                'title' => $data['title'] ?? "{$component->code} {$sequence}",
                'given_on' => $data['given_on'] ?? null,
                'max_score' => $data['max_score'] ?? null,
                'sequence' => $sequence,
            ]);

            if ($period->status === ClassPeriodStatus::NotStarted) {
                $period->update(['status' => ClassPeriodStatus::Draft]);
            }
        });

        return back();
    }

    public function updateColumn(SaveAssessmentColumnRequest $request, ClassOffering $classOffering, GradingPeriod $gradingPeriod, AssessmentItem $assessmentItem): RedirectResponse
    {
        [$period] = $this->editablePeriod($classOffering, $gradingPeriod);
        abort_unless((int) $assessmentItem->class_period_id === (int) $period->id, 404);

        $data = $request->validated();
        $highest = $assessmentItem->scores()->max('raw_score');

        if ($highest !== null) {
            if (! isset($data['max_score'])) {
                throw ValidationException::withMessages(['max_score' => 'A maximum is required because scores are already entered.']);
            }

            if (bccomp((string) $highest, (string) $data['max_score'], 2) > 0) {
                throw ValidationException::withMessages(['max_score' => "The maximum cannot be below an entered score ({$highest})."]);
            }
        }

        $assessmentItem->update([
            'title' => $data['title'],
            'given_on' => $data['given_on'] ?? null,
            'max_score' => $data['max_score'] ?? null,
        ]);

        $this->refreshDrafts($period);

        return back();
    }

    public function destroyColumn(Request $request, ClassOffering $classOffering, GradingPeriod $gradingPeriod, AssessmentItem $assessmentItem): RedirectResponse
    {
        [$period] = $this->editablePeriod($classOffering, $gradingPeriod);
        abort_unless((int) $assessmentItem->class_period_id === (int) $period->id, 404);

        if ($assessmentItem->scores()->exists() && ! $request->boolean('confirm')) {
            throw ValidationException::withMessages(['confirm' => 'This column has scores. Confirm to remove it together with its scores.']);
        }

        $assessmentItem->delete();
        $this->refreshDrafts($period);

        return back();
    }

    /** @return array{0: GradingScheme, 1: ?WeightProfile} */
    private function resolve(ClassOffering $offering, GradingPeriod $term): array
    {
        Gate::authorize('teach', $offering);

        try {
            $scheme = $offering->effectiveScheme();
        } catch (RuntimeException) {
            abort(404);
        }

        // Decision 18: a class uses the top-level periods of its effective scheme.
        abort_unless((int) $term->grading_scheme_id === (int) $scheme->id && $term->parent_id === null, 404);

        try {
            $profile = $offering->effectiveWeightProfile();
        } catch (RuntimeException) {
            $profile = null;
        }

        return [$scheme, $profile];
    }

    /** @return array{0: ClassPeriod, 1: WeightProfile} */
    private function editablePeriod(ClassOffering $offering, GradingPeriod $term): array
    {
        [, $profile] = $this->resolve($offering, $term);
        abort_if($profile === null, 403, 'This class has no usable weight profile.');

        $period = ClassPeriod::firstOrCreate([
            'class_offering_id' => $offering->id,
            'grading_period_id' => $term->id,
        ])->fresh();

        abort_unless($period->status->isEditable(), 403, 'This term can no longer be edited.');

        return [$period, $profile];
    }

    /** Keep existing draft results in step with column changes (decision 15). */
    private function refreshDrafts(ClassPeriod $period): void
    {
        if ($period->periodGrades()->exists()) {
            app(PeriodGradeService::class)->recomputeAll($period);
        }
    }

    /** A result is complete only when every component has a percent and nothing is pending. */
    private function isComplete(PeriodGrade $grade): bool
    {
        $rows = collect($grade->breakdown ?? []);

        return $rows->isNotEmpty()
            && $rows->every(fn ($row) => ($row['percent'] ?? null) !== null && ($row['pending'] ?? 1) === 0);
    }
}
