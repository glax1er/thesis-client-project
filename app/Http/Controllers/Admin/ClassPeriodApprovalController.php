<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\User;
use App\Services\Grading\PeriodGradeService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassPeriodApprovalController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', ClassOffering::class);

        $periods = ClassPeriod::query()
            ->with(['classOffering.subject', 'classOffering.section', 'classOffering.semester.schoolYear', 'gradingPeriod'])
            ->where('status', ClassPeriodStatus::Submitted)
            ->orderBy('submitted_at')
            ->get()
            ->map(fn (ClassPeriod $period) => [
                'id' => $period->id,
                'status' => $period->status->value,
                'submitted_at' => $period->submitted_at?->toDateTimeString(),
                'subject' => $period->classOffering->subject->code.' · '.$period->classOffering->subject->title,
                'section' => $period->classOffering->section->code,
                'semester' => $period->classOffering->semester->schoolYear->name.' · '.$period->classOffering->semester->name,
                'term' => $period->gradingPeriod->name,
                'approve_url' => route('admin.class-periods.approve', $period, false),
            ])
            ->values();

        return Inertia::render('admin/class-periods/index', ['periods' => $periods]);
    }

    public function approve(ClassPeriod $classPeriod, Request $request, PeriodGradeService $service): RedirectResponse
    {
        Gate::authorize('update', $classPeriod->classOffering);

        try {
            $user = $request->user();
            abort_unless($user instanceof User, 403);
            $service->approve($classPeriod, $user);
        } catch (DomainException $exception) {
            abort(403, $exception->getMessage());
        }

        return back();
    }
}
