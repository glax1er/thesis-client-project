<?php

namespace App\Http\Controllers\Teacher;

use App\Concerns\WorksheetAccess;
use App\Exceptions\IncompleteGradesException;
use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Models\GradingPeriod;
use App\Models\User;
use App\Services\Grading\PeriodGradeService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PeriodPostController extends Controller
{
    use WorksheetAccess;

    public function __invoke(ClassOffering $classOffering, GradingPeriod $gradingPeriod, Request $request, PeriodGradeService $service): RedirectResponse
    {
        [$period] = $this->editablePeriod($classOffering, $gradingPeriod);

        try {
            $user = $request->user();
            abort_unless($user instanceof User, 403);
            $service->submit($period, $user);
        } catch (IncompleteGradesException $exception) {
            throw ValidationException::withMessages([
                'post' => 'Complete grades are required for: '.implode(', ', $exception->students).'.',
            ]);
        } catch (DomainException $exception) {
            abort(403, $exception->getMessage());
        }

        return back();
    }
}
