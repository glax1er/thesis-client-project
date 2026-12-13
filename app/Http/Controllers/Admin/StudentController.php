<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetStudentPasswordRequest;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Student::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $students = Student::query()
            ->select(['id', 'user_id', 'student_no', 'first_name', 'last_name', 'contact_no', 'is_active'])
            ->with(['user:id,username,name,is_active,role'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('student_no', 'like', $pattern)
                        ->orWhere('first_name', 'like', $pattern)
                        ->orWhere('last_name', 'like', $pattern)
                        // Full-name searches: "Juan Dela Cruz" and "Dela Cruz, Juan".
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$pattern])
                        ->orWhereRaw("CONCAT(last_name, ', ', first_name) LIKE ?", [$pattern]);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Student $student) => [
                'id' => $student->id,
                'student_no' => $student->student_no,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'contact_no' => $student->contact_no,
                'is_active' => $student->is_active,
                'user' => [
                    'id' => $student->user->id,
                    'username' => $student->user->username,
                    'name' => $student->user->name,
                    'is_active' => $student->user->is_active,
                    'role' => $student->user->role->value,
                ],
            ]);

        return Inertia::render('admin/students/index', [
            'students' => $students,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Student::class);

        return Inertia::render('admin/students/create');
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                // Decision 2: the (lowercase) student number is the username.
                'username' => Str::lower($data['student_no']),
                'email' => null,
                'password' => $data['password'],
                'role' => UserRole::Student,
                'is_active' => true,
            ]);

            Student::create([
                'user_id' => $user->id,
                'student_no' => $data['student_no'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'contact_no' => $data['contact_no'] ?? null,
                'is_active' => true,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student created.')]);

        return to_route('admin.students.index');
    }

    public function edit(Student $student): Response
    {
        Gate::authorize('update', $student);

        $student->load(['user:id,username,name,is_active,role']);

        return Inertia::render('admin/students/edit', [
            'student' => [
                'id' => $student->id,
                'student_no' => $student->student_no,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'contact_no' => $student->contact_no,
                'is_active' => $student->is_active,
                'user' => [
                    'id' => $student->user->id,
                    'username' => $student->user->username,
                    'name' => $student->user->name,
                    'is_active' => $student->user->is_active,
                    'role' => $student->user->role->value,
                ],
            ],
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $student) {
            $student->update($data);

            // Keep the login in sync: username follows the student number,
            // display name follows first/last name (decision 2).
            $student->user->update([
                'username' => Str::lower($data['student_no']),
                'name' => trim($data['first_name'].' '.$data['last_name']),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student updated.')]);

        return to_route('admin.students.index');
    }

    /** Deactivate the student and their login together (decision 3). */
    public function deactivate(Student $student): RedirectResponse
    {
        Gate::authorize('deactivate', $student);

        DB::transaction(function () use ($student) {
            $student->update(['is_active' => false]);
            $student->user->update(['is_active' => false]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student deactivated.')]);

        return to_route('admin.students.edit', $student);
    }

    public function reactivate(Student $student): RedirectResponse
    {
        Gate::authorize('reactivate', $student);

        DB::transaction(function () use ($student) {
            $student->update(['is_active' => true]);
            $student->user->update(['is_active' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student reactivated.')]);

        return to_route('admin.students.edit', $student);
    }

    public function resetPassword(ResetStudentPasswordRequest $request, Student $student): RedirectResponse
    {
        $student->user->update(['password' => $request->validated('password')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password reset.')]);

        return to_route('admin.students.edit', $student);
    }
}
