<?php

namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Services\Portals\ReadOnlyGradePortalService;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GuardianPortalController extends Controller
{
    public function __invoke(Request $request, ReadOnlyGradePortalService $portal, AttendanceService $attendance): Response
    {
        $guardian = Guardian::query()->where('user_id', $request->user()->id)->firstOrFail();
        Gate::authorize('viewPortal', $guardian);

        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? now()->format('Y-m');

        $gradeStudents = collect($portal->forGuardian($guardian))->keyBy('id');
        $students = collect($portal->attendanceForGuardian($guardian, Carbon::createFromFormat('Y-m', $month), $attendance))
            ->map(fn (array $student) => $student + ['classes' => $gradeStudents->get($student['id'])['classes'] ?? []])
            ->all();

        return Inertia::render('guardian/home', ['month' => $month, 'students' => $students]);
    }
}
