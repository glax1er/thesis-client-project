<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Attendance\AttendanceService;
use App\Services\Portals\ReadOnlyGradePortalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudentPortalController extends Controller
{
    public function __invoke(Request $request, ReadOnlyGradePortalService $portal, AttendanceService $attendance): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        Gate::authorize('viewPortal', $student);

        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? now()->format('Y-m');

        return Inertia::render('student/home', $portal->forStudent($student) + [
            'month' => $month,
            'attendance' => $portal->attendanceForStudent($student, Carbon::createFromFormat('Y-m', $month), $attendance),
        ]);
    }
}
