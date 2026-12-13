<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSchoolYearRequest;
use App\Http\Requests\Admin\UpdateSchoolYearRequest;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolYearController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SchoolYear::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $schoolYears = SchoolYear::query()
            ->select(['id', 'name', 'is_current'])
            ->when($pattern !== null, fn (Builder $query) => $query->where('name', 'like', $pattern))
            ->orderByDesc('name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (SchoolYear $schoolYear) => [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
                'is_current' => $schoolYear->is_current,
            ]);

        return Inertia::render('admin/school-years/index', [
            'schoolYears' => $schoolYears,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', SchoolYear::class);

        return Inertia::render('admin/school-years/create');
    }

    public function store(StoreSchoolYearRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_current'] = filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data) {
            // ASSUMPTION: at most one current school year (see trait).
            if ($data['is_current']) {
                SchoolYear::query()->where('is_current', true)->update(['is_current' => false]);
            }

            SchoolYear::create($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('School year created.')]);

        return to_route('admin.school-years.index');
    }

    public function edit(SchoolYear $schoolYear): Response
    {
        Gate::authorize('update', $schoolYear);

        return Inertia::render('admin/school-years/edit', [
            'schoolYear' => [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
                'is_current' => $schoolYear->is_current,
            ],
        ]);
    }

    public function update(UpdateSchoolYearRequest $request, SchoolYear $schoolYear): RedirectResponse
    {
        $data = $request->validated();
        $data['is_current'] = filter_var($data['is_current'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data, $schoolYear) {
            if ($data['is_current']) {
                SchoolYear::query()
                    ->where('is_current', true)
                    ->whereKeyNot($schoolYear->id)
                    ->update(['is_current' => false]);
            }

            $schoolYear->update($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('School year updated.')]);

        return to_route('admin.school-years.index');
    }
}
