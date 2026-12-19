<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSectionRequest;
use App\Http\Requests\Admin\UpdateSectionRequest;
use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SectionController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Section::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $sections = Section::query()
            ->select(['id', 'code', 'year_level', 'strand', 'adviser_id'])
            ->with(['adviser:id,full_name,employee_no'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('code', 'like', $pattern)
                        ->orWhere('year_level', 'like', $pattern)
                        ->orWhere('strand', 'like', $pattern)
                        ->orWhereHas('adviser', fn (Builder $teacher) => $teacher->where('full_name', 'like', $pattern));
                });
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Section $section) => [
                'id' => $section->id,
                'code' => $section->code,
                'year_level' => $section->year_level,
                'strand' => $section->strand,
                'adviser_id' => $section->adviser_id,
                'adviser' => $section->adviser ? [
                    'id' => $section->adviser->id,
                    'full_name' => $section->adviser->full_name,
                    'employee_no' => $section->adviser->employee_no,
                ] : null,
            ]);

        return Inertia::render('admin/sections/index', [
            'sections' => $sections,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Section::class);

        return Inertia::render('admin/sections/create', [
            'teachers' => $this->teacherOptions(),
        ]);
    }

    public function store(StoreSectionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['adviser_id'] = $data['adviser_id'] ?? null;
        $data['strand'] = $data['strand'] ?? null;

        Section::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section created.')]);

        return to_route('admin.sections.index');
    }

    public function edit(Section $section): Response
    {
        Gate::authorize('update', $section);

        $section->load(['adviser:id,full_name,employee_no']);

        return Inertia::render('admin/sections/edit', [
            'section' => [
                'id' => $section->id,
                'code' => $section->code,
                'year_level' => $section->year_level,
                'strand' => $section->strand,
                'adviser_id' => $section->adviser_id,
                'adviser' => $section->adviser ? [
                    'id' => $section->adviser->id,
                    'full_name' => $section->adviser->full_name,
                    'employee_no' => $section->adviser->employee_no,
                ] : null,
            ],
            'teachers' => $this->teacherOptions(),
        ]);
    }

    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $data = $request->validated();
        $data['adviser_id'] = $data['adviser_id'] ?? null;
        $data['strand'] = $data['strand'] ?? null;

        $section->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section updated.')]);

        return to_route('admin.sections.index');
    }

    /** @return array<int, array{id: int, full_name: string, employee_no: string|null}> */
    private function teacherOptions(): array
    {
        return Teacher::query()
            ->select(['id', 'full_name', 'employee_no'])
            ->orderBy('full_name')
            ->get()
            ->map(fn (Teacher $teacher) => [
                'id' => $teacher->id,
                'full_name' => $teacher->full_name,
                'employee_no' => $teacher->employee_no,
            ])
            ->all();
    }
}
