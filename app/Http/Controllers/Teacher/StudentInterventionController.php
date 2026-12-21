<?php

namespace App\Http\Controllers\Teacher;

use App\Concerns\WorksheetAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\SaveStudentInterventionsRequest;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\GradingPeriod;
use App\Models\PeriodGrade;
use App\Models\User;
use App\Services\Grading\StudentInterventionService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class StudentInterventionController extends Controller
{
    use WorksheetAccess;

    public function store(SaveStudentInterventionsRequest $request, ClassOffering $classOffering, GradingPeriod $gradingPeriod, StudentInterventionService $service): RedirectResponse
    {
        $this->resolve($classOffering, $gradingPeriod);
        $period = ClassPeriod::query()
            ->where('class_offering_id', $classOffering->id)
            ->where('grading_period_id', $gradingPeriod->id)
            ->firstOrFail();
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $service->replace(
                $period,
                PeriodGrade::findOrFail($request->validated('period_grade_id')),
                $user,
                $request->validated('items')
            );
        } catch (DomainException $exception) {
            abort(403, $exception->getMessage());
        }

        return back();
    }
}
