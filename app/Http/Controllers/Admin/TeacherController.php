<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetTeacherPasswordRequest;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Teacher::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $teachers = Teacher::query()
            ->select(['id', 'user_id', 'employee_no', 'full_name', 'contact_no', 'is_active'])
            ->with(['user:id,username,name,is_active,role'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('employee_no', 'like', $pattern)
                        ->orWhere('full_name', 'like', $pattern)
                        ->orWhereHas('user', fn (Builder $user) => $user
                            ->where('username', 'like', $pattern)
                            ->orWhere('name', 'like', $pattern));
                });
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Teacher $teacher) => [
                'id' => $teacher->id,
                'employee_no' => $teacher->employee_no,
                'full_name' => $teacher->full_name,
                'contact_no' => $teacher->contact_no,
                'is_active' => $teacher->is_active,
                'user' => [
                    'id' => $teacher->user->id,
                    'username' => $teacher->user->username,
                    'name' => $teacher->user->name,
                    'is_active' => $teacher->user->is_active,
                    'role' => $teacher->user->role->value,
                ],
            ]);

        return Inertia::render('admin/teachers/index', [
            'teachers' => $teachers,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Teacher::class);

        return Inertia::render('admin/teachers/create');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['full_name'],
                // ASSUMPTION: the (lowercase) employee number is the username,
                // mirroring the student number (decision 2).
                'username' => Str::lower($data['employee_no']),
                'email' => null,
                'password' => $data['password'],
                'role' => UserRole::Teacher,
                'is_active' => true,
            ]);

            Teacher::create([
                'user_id' => $user->id,
                'employee_no' => $data['employee_no'],
                'full_name' => $data['full_name'],
                'contact_no' => $data['contact_no'] ?? null,
                'is_active' => true,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teacher created.')]);

        return to_route('admin.teachers.index');
    }

    public function edit(Teacher $teacher): Response
    {
        Gate::authorize('update', $teacher);

        $teacher->load(['user:id,username,name,is_active,role']);

        return Inertia::render('admin/teachers/edit', [
            'teacher' => [
                'id' => $teacher->id,
                'employee_no' => $teacher->employee_no,
                'full_name' => $teacher->full_name,
                'contact_no' => $teacher->contact_no,
                'is_active' => $teacher->is_active,
                'user' => [
                    'id' => $teacher->user->id,
                    'username' => $teacher->user->username,
                    'name' => $teacher->user->name,
                    'is_active' => $teacher->user->is_active,
                    'role' => $teacher->user->role->value,
                ],
            ],
        ]);
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $teacher) {
            $teacher->update($data);

            // Keep the login in sync: username follows the employee number,
            // display name follows the full name.
            $teacher->user->update([
                'username' => Str::lower($data['employee_no']),
                'name' => $data['full_name'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teacher updated.')]);

        return to_route('admin.teachers.index');
    }

    /** Deactivate the teacher and their login together (decision 3). */
    public function deactivate(Teacher $teacher): RedirectResponse
    {
        Gate::authorize('deactivate', $teacher);

        DB::transaction(function () use ($teacher) {
            $teacher->update(['is_active' => false]);
            $teacher->user->update(['is_active' => false]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teacher deactivated.')]);

        return to_route('admin.teachers.edit', $teacher);
    }

    public function reactivate(Teacher $teacher): RedirectResponse
    {
        Gate::authorize('reactivate', $teacher);

        DB::transaction(function () use ($teacher) {
            $teacher->update(['is_active' => true]);
            $teacher->user->update(['is_active' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teacher reactivated.')]);

        return to_route('admin.teachers.edit', $teacher);
    }

    public function resetPassword(ResetTeacherPasswordRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->user->update(['password' => $request->validated('password')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password reset.')]);

        return to_route('admin.teachers.edit', $teacher);
    }
}
