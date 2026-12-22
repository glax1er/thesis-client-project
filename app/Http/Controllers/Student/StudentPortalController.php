<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Portals\ReadOnlyGradePortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StudentPortalController extends Controller
{
    public function __invoke(Request $request, ReadOnlyGradePortalService $portal): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        Gate::authorize('viewPortal', $student);

        return Inertia::render('student/home', $portal->forStudent($student));
    }
}
