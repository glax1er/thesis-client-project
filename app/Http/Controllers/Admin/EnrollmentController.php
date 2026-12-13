<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Concerns\MasterDataOptions;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEnrollmentRequest;
use App\Http\Requests\Admin\UpdateEnrollmentRequest;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    use ListSearch, MasterDataOptions;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Enrollment::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $enrollments = Enrollment::query()
            ->select(['id', 'student_id', 'section_id', 'semester_id', 'status'])
            ->with([
                'student:id,student_no,first_name,last_name',
                'section:id,code',
                'semester.schoolYear:id,name',
            ])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->whereHas('student', function (Builder $student) use ($pattern) {
                        $student->where('student_no', 'like', $pattern)
                            ->orWhere('first_name', 'like', $pattern)
                            ->orWhere('last_name', 'like', $pattern)
                            ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", [$pattern])
                            ->orWhereRaw("CONCAT(last_name, ', ', first_name) LIKE ?", [$pattern]);
                    })
                        ->orWhereHas('section', fn (Builder $section) => $section->where('code', 'like', $pattern))
                        ->orWhereHas('semester', fn (Builder $semester) => $semester
                            ->where('name', 'like', $pattern)
                            ->orWhereHas('schoolYear', fn (Builder $year) => $year->where('name', 'like', $pattern)));
                });
            })
            ->orderByDesc('semester_id')
            ->orderBy('section_id')
            ->orderBy('student_id')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Enrollment $enrollment) => $this->summary($enrollment));

        return Inertia::render('admin/enrollments/index', [
            'enrollments' => $enrollments,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Enrollment::class);

        return Inertia::render('admin/enrollments/create', [
            'students' => $this->studentOptions(),
            'sections' => $this->sectionOptions(),
            'semesters' => $this->semesterOptions(),
        ]);
    }

    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = EnrollmentStatus::Enrolled;

        Enrollment::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Student enrolled.')]);

        return to_route('admin.enrollments.index');
    }

    public function edit(Enrollment $enrollment): Response
    {
        Gate::authorize('update', $enrollment);

        $enrollment->load([
            'student:id,student_no,first_name,last_name',
            'section:id,code',
            'semester.schoolYear:id,name',
        ]);

        return Inertia::render('admin/enrollments/edit', [
            'enrollment' => $this->summary($enrollment),
            'students' => $this->studentOptions(),
            'sections' => $this->sectionOptions(),
            'semesters' => $this->semesterOptions(),
        ]);
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): RedirectResponse
    {
        $enrollment->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Enrollment updated.')]);

        return to_route('admin.enrollments.index');
    }

    /** @return array<string, mixed> */
    private function summary(Enrollment $enrollment): array
    {
        return [
            'id' => $enrollment->id,
            'student_id' => $enrollment->student_id,
            'section_id' => $enrollment->section_id,
            'semester_id' => $enrollment->semester_id,
            'status' => $enrollment->status->value,
            'student' => [
                'id' => $enrollment->student->id,
                'student_no' => $enrollment->student->student_no,
                'first_name' => $enrollment->student->first_name,
                'last_name' => $enrollment->student->last_name,
            ],
            'section' => [
                'id' => $enrollment->section->id,
                'code' => $enrollment->section->code,
            ],
            'semester' => [
                'id' => $enrollment->semester->id,
                'name' => $enrollment->semester->name,
                'school_year_name' => $enrollment->semester->schoolYear->name,
            ],
        ];
    }

    /** @return array<int, array{id: int, student_no: string, first_name: string, last_name: string, is_active: bool}> */
    private function studentOptions(): array
    {
        return Student::query()
            ->select(['id', 'student_no', 'first_name', 'last_name', 'is_active'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'student_no' => $student->student_no,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'is_active' => $student->is_active,
            ])
            ->all();
    }
}
