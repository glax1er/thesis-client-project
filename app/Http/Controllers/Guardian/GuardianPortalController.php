<?php

namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Services\Portals\ReadOnlyGradePortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GuardianPortalController extends Controller
{
    public function __invoke(Request $request, ReadOnlyGradePortalService $portal): Response
    {
        $guardian = Guardian::query()->where('user_id', $request->user()->id)->firstOrFail();
        Gate::authorize('viewPortal', $guardian);

        return Inertia::render('guardian/home', ['students' => $portal->forGuardian($guardian)]);
    }
}
