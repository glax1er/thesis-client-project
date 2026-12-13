<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSemesterRequest;
use App\Http\Requests\Admin\UpdateSemesterRequest;
use App\Models\SchoolYear;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SemesterController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Semester::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $semesters = Semester::query()
            ->select(['id', 'school_year_id', 'name', 'start_date', 'end_date', 'is_current'])
            ->with(['schoolYear:id,name'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('name', 'like', $pattern)
                        ->orWhereHas('schoolYear', fn (Builder $year) => $year->where('name', 'like', $pattern));
                });
            })
            ->orderByDesc('school_year_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Semester $semester) => [
                'id' => $semester->id,
                'school_year_id' => $semester->school_year_id,
                'school_year' => [
                    'id' => $semester->schoolYear->id,
                    'name' => $semester->schoolYear->name,
                ],
                'name' => $semester->name,
                'start_date' => $semester->start_date?->format('Y-m-d'),
                'end_date' => $semester->end_date?->format('Y-m-d'),
                'is_current' => $semester->is_current,
            ]);

        return Inertia::render('admin/semesters/index', [
            'semesters' => $semesters,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Semester::class);

        return Inertia::render('admin/semesters/create', [
            'school_years' => $this->schoolYearOptions(),
        ]);
    }

    public function store(StoreSemesterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_current'] = filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data) {
            if ($data['is_current']) {
                $this->clearCurrentInYear($data['school_year_id']);
            }

            Semester::create($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Semester created.')]);

        return to_route('admin.semesters.index');
    }

    public function edit(Semester $semester): Response
    {
        Gate::authorize('update', $semester);

        $semester->load(['schoolYear:id,name']);

        return Inertia::render('admin/semesters/edit', [
            'semester' => [
                'id' => $semester->id,
                'school_year_id' => $semester->school_year_id,
                'school_year' => [
                    'id' => $semester->schoolYear->id,
                    'name' => $semester->schoolYear->name,
                ],
                'name' => $semester->name,
                'start_date' => $semester->start_date?->format('Y-m-d'),
                'end_date' => $semester->end_date?->format('Y-m-d'),
                'is_current' => $semester->is_current,
            ],
            'school_years' => $this->schoolYearOptions(),
        ]);
    }

    public function update(UpdateSemesterRequest $request, Semester $semester): RedirectResponse
    {
        $data = $request->validated();
        $data['is_current'] = filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data, $semester) {
            if ($data['is_current']) {
                $this->clearCurrentInYear($data['school_year_id'], $semester->id);
            }

            $semester->update($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Semester updated.')]);

        return to_route('admin.semesters.index');
    }

    /**
     * Unmark every other semester of the school year as current
     * (ASSUMPTION: is_current is scoped per school year).
     */
    private function clearCurrentInYear(int $schoolYearId, ?int $exceptId = null): void
    {
        Semester::query()
            ->where('school_year_id', $schoolYearId)
            ->where('is_current', true)
            ->when($exceptId !== null, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->update(['is_current' => false]);
    }

    /** @return array<int, array{id: int, name: string}> */
    private function schoolYearOptions(): array
    {
        return SchoolYear::query()
            ->select(['id', 'name'])
            ->orderByDesc('name')
            ->get()
            ->map(fn (SchoolYear $schoolYear) => [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
            ])
            ->all();
    }
}
