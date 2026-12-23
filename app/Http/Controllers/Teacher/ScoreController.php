<?php

namespace App\Http\Controllers\Teacher;

use App\Concerns\WorksheetAccess;
use App\Enums\ClassPeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SaveScoresRequest;
use App\Models\AssessmentItem;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\Score;
use App\Services\Grading\PeriodGradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScoreController extends Controller
{
    use WorksheetAccess;

    public function store(SaveScoresRequest $request, ClassOffering $classOffering, GradingPeriod $gradingPeriod): RedirectResponse
    {
        [$period, $profile] = $this->editablePeriod($classOffering, $gradingPeriod);

        $cells = $request->validated('cells');

        $componentIds = $profile->components->pluck('id')->flip();

        $items = AssessmentItem::where('class_period_id', $period->id)->get()->keyBy('id');

        $enrollments = Enrollment::query()
            ->where('section_id', $classOffering->section_id)
            ->where('semester_id', $classOffering->semester_id)
            ->where('status', 'enrolled')
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->get()->keyBy('id');

        $messages = [];
        $validCells = [];

        foreach ($cells as $i => $cell) {
            $item = $items->get((int) $cell['assessment_item_id']);
            $enrollment = $enrollments->get((int) $cell['enrollment_id']);

            if (! $item) {
                $messages["cells.{$i}.assessment_item_id"][] = 'That assessment item is not part of this class period.';

                continue;
            }

            if (! isset($componentIds[(int) $item->grade_component_id])) {
                $messages["cells.{$i}.assessment_item_id"][] = "That item's component is not in this class's weight profile.";

                continue;
            }

            if (! $enrollment) {
                $messages["cells.{$i}.enrollment_id"][] = 'That enrollment is not part of this class.';

                continue;
            }

            if ($item->max_score === null && ($cell['raw_score'] !== null || $cell['is_missing'])) {
                $messages["cells.{$i}.raw_score"][] = 'This item has no maximum score, so no score or missing mark may be entered.';

                continue;
            }

            if ($cell['raw_score'] !== null && bccomp((string) $cell['raw_score'], (string) $item->max_score, 2) > 0) {
                $messages["cells.{$i}.raw_score"][] = 'The raw score cannot exceed the item maximum.';

                continue;
            }

            if ($cell['is_missing'] && $cell['raw_score'] !== null) {
                $messages["cells.{$i}.is_missing"][] = 'A missing mark requires a null raw score.';

                continue;
            }

            $validCells[] = $cell;
        }

        if ($messages !== []) {
            throw ValidationException::withMessages($messages);
        }

        $affectedEnrollmentIds = [];

        DB::transaction(function () use ($validCells, &$affectedEnrollmentIds) {
            foreach ($validCells as $cell) {
                $affectedEnrollmentIds[] = $cell['enrollment_id'];

                if ($cell['raw_score'] === null && ! $cell['is_missing']) {
                    Score::where('assessment_item_id', $cell['assessment_item_id'])
                        ->where('enrollment_id', $cell['enrollment_id'])
                        ->get()
                        ->each->delete();

                    continue;
                }

                Score::updateOrCreate(
                    ['assessment_item_id' => $cell['assessment_item_id'], 'enrollment_id' => $cell['enrollment_id']],
                    ['raw_score' => $cell['raw_score'], 'is_missing' => $cell['is_missing']]
                );
            }

            $affectedEnrollmentIds = array_unique($affectedEnrollmentIds);
        });

        if ($period->status === ClassPeriodStatus::NotStarted) {
            $period->update(['status' => ClassPeriodStatus::Draft]);
        }

        foreach (array_unique($affectedEnrollmentIds) as $enrollmentId) {
            app(PeriodGradeService::class)->recompute($period, Enrollment::find($enrollmentId));
        }

        return back();
    }
}
