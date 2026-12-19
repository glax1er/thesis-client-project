<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGradeComponentRequest;
use App\Http\Requests\Admin\UpdateGradeComponentRequest;
use App\Models\GradeComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GradeComponentController extends Controller
{
    use GradingOptions, ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GradeComponent::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $gradeComponents = GradeComponent::query()
            ->select(['id', 'grading_scheme_id', 'code', 'name', 'sequence'])
            ->with(['scheme:id,name'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('code', 'like', $pattern)
                        ->orWhere('name', 'like', $pattern)
                        ->orWhereHas('scheme', fn (Builder $scheme) => $scheme->where('name', 'like', $pattern));
                });
            })
            ->orderBy('grading_scheme_id')
            ->orderBy('sequence')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (GradeComponent $component) => [
                'id' => $component->id,
                'grading_scheme_id' => $component->grading_scheme_id,
                'code' => $component->code,
                'name' => $component->name,
                'sequence' => $component->sequence,
                'scheme_name' => $component->scheme->name,
            ]);

        return Inertia::render('admin/grade-components/index', [
            'gradeComponents' => $gradeComponents,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', GradeComponent::class);

        return Inertia::render('admin/grade-components/create', [
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    public function store(StoreGradeComponentRequest $request): RedirectResponse
    {
        GradeComponent::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grade component created.')]);

        return to_route('admin.grade-components.index');
    }

    public function edit(GradeComponent $gradeComponent): Response
    {
        Gate::authorize('update', $gradeComponent);

        $gradeComponent->load('scheme:id,name');

        return Inertia::render('admin/grade-components/edit', [
            'gradeComponent' => [
                'id' => $gradeComponent->id,
                'grading_scheme_id' => $gradeComponent->grading_scheme_id,
                'code' => $gradeComponent->code,
                'name' => $gradeComponent->name,
                'sequence' => $gradeComponent->sequence,
                'scheme_name' => $gradeComponent->scheme->name,
            ],
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    public function update(UpdateGradeComponentRequest $request, GradeComponent $gradeComponent): RedirectResponse
    {
        $gradeComponent->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grade component updated.')]);

        return to_route('admin.grade-components.index');
    }
}
