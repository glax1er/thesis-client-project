<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LinkGuardianStudentRequest;
use App\Http\Requests\Admin\ResetGuardianPasswordRequest;
use App\Http\Requests\Admin\StoreGuardianRequest;
use App\Http\Requests\Admin\UpdateGuardianRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GuardianController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Guardian::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $guardians = Guardian::query()
            ->select(['id', 'user_id', 'full_name', 'contact_no', 'is_active'])
            ->with(['user:id,username,name,is_active,role'])
            ->withCount('students')
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('full_name', 'like', $pattern)
                        ->orWhereHas('user', fn (Builder $user) => $user
                            ->where('username', 'like', $pattern)
                            ->orWhere('name', 'like', $pattern));
                });
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Guardian $guardian) => [
                'id' => $guardian->id,
                'full_name' => $guardian->full_name,
                'contact_no' => $guardian->contact_no,
                'is_active' => $guardian->is_active,
                'students_count' => $guardian->students_count,
                'user' => [
                    'id' => $guardian->user->id,
                    'username' => $guardian->user->username,
                    'name' => $guardian->user->name,
                    'is_active' => $guardian->user->is_active,
                    'role' => $guardian->user->role->value,
                ],
            ]);

        return Inertia::render('admin/guardians/index', [
            'guardians' => $guardians,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Guardian::class);

        return Inertia::render('admin/guardians/create');
    }

    public function store(StoreGuardianRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['full_name'],
                // ASSUMPTION: guardians have no ID-number column, so the admin
                // enters the username; it is stored lowercase (decision 2).
                'username' => Str::lower($data['username']),
                'email' => null,
                'password' => $data['password'],
                'role' => UserRole::Guardian,
                'is_active' => true,
            ]);

            Guardian::create([
                'user_id' => $user->id,
                'full_name' => $data['full_name'],
                'contact_no' => $data['contact_no'] ?? null,
                'is_active' => true,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Guardian created.')]);

        return to_route('admin.guardians.index');
    }

    public function edit(Guardian $guardian): Response
    {
        Gate::authorize('update', $guardian);

        $guardian->load(['user:id,username,name,is_active,role']);

        $linkedStudentIds = $guardian->students()->pluck('students.id');

        $linkedStudents = $guardian->students()
            ->select(['students.id', 'students.student_no', 'students.first_name', 'students.last_name', 'students.is_active'])
            ->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->get()
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'student_no' => $student->student_no,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'is_active' => $student->is_active,
                'relationship' => $student->pivot->relationship,
            ]);

        // ASSUMPTION: every not-yet-linked student is offered in the link
        // form's dropdown. Fine at thesis scale; add search/pagination here
        // if the student list grows large.
        $availableStudents = Student::query()
            ->select(['id', 'student_no', 'first_name', 'last_name', 'is_active'])
            ->whereNotIn('id', $linkedStudentIds)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'student_no' => $student->student_no,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'is_active' => $student->is_active,
            ]);

        return Inertia::render('admin/guardians/edit', [
            'guardian' => [
                'id' => $guardian->id,
                'full_name' => $guardian->full_name,
                'contact_no' => $guardian->contact_no,
                'is_active' => $guardian->is_active,
                'user' => [
                    'id' => $guardian->user->id,
                    'username' => $guardian->user->username,
                    'name' => $guardian->user->name,
                    'is_active' => $guardian->user->is_active,
                    'role' => $guardian->user->role->value,
                ],
            ],
            'linked_students' => $linkedStudents,
            'available_students' => $availableStudents,
        ]);
    }

    public function update(UpdateGuardianRequest $request, Guardian $guardian): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $guardian) {
            // `username` lives on the user, not the guardian profile, and
            // `is_active` is never accepted from this form (see
            // GuardianValidationRules) — deactivation flips both together
            // via the dedicated actions below.
            $guardian->update([
                'full_name' => $data['full_name'],
                'contact_no' => $data['contact_no'] ?? null,
            ]);

            $guardian->user->update([
                'username' => Str::lower($data['username']),
                'name' => $data['full_name'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Guardian updated.')]);

        return to_route('admin.guardians.index');
    }

    /** Link a student to this guardian (pivot row only — nobody is deleted). */
    public function linkStudent(LinkGuardianStudentRequest $request, Guardian $guardian): RedirectResponse
    {
        $data = $request->validated();

        $guardian->students()->attach($data['student_id'], [
            'relationship' => $data['relationship'] ?? null,
        ]);
        app(AuditLogger::class)->record('linked', $guardian, null, [
            'student_id' => (int) $data['student_id'],
            'relationship' => $data['relationship'] ?? null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student linked.')]);

        return to_route('admin.guardians.edit', $guardian);
    }

    /** Unlink a student from this guardian (removes the pivot row only). */
    public function unlinkStudent(Guardian $guardian, Student $student): RedirectResponse
    {
        Gate::authorize('detachStudent', $guardian);

        if (! $guardian->students()->where('students.id', $student->id)->exists()) {
            abort(404);
        }

        $guardian->students()->detach($student->id);
        app(AuditLogger::class)->record('unlinked', $guardian, ['student_id' => $student->id], null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student unlinked.')]);

        return to_route('admin.guardians.edit', $guardian);
    }

    /** Deactivate the guardian and their login together (decision 3). */
    public function deactivate(Guardian $guardian): RedirectResponse
    {
        Gate::authorize('deactivate', $guardian);

        DB::transaction(function () use ($guardian) {
            $guardian->update(['is_active' => false]);
            $guardian->user->update(['is_active' => false]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Guardian deactivated.')]);

        return to_route('admin.guardians.edit', $guardian);
    }

    public function reactivate(Guardian $guardian): RedirectResponse
    {
        Gate::authorize('reactivate', $guardian);

        DB::transaction(function () use ($guardian) {
            $guardian->update(['is_active' => true]);
            $guardian->user->update(['is_active' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Guardian reactivated.')]);

        return to_route('admin.guardians.edit', $guardian);
    }

    public function resetPassword(ResetGuardianPasswordRequest $request, Guardian $guardian): RedirectResponse
    {
        $guardian->user->update(['password' => $request->validated('password')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password reset.')]);

        return to_route('admin.guardians.edit', $guardian);
    }
}
