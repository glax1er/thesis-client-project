<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGradingSchemeRequest;
use App\Http\Requests\Admin\UpdateGradingSchemeRequest;
use App\Models\GradingScheme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GradingSchemeController extends Controller
{
    use GradingOptions, ListSearch;

    /**
     * The Grading Rules landing (Step C navigation): opens on the
     * default scheme, or the only/first scheme when none is marked
     * default, or scheme creation when no scheme exists yet.
     */
    public function current(): RedirectResponse
    {
        Gate::authorize('viewAny', GradingScheme::class);

        $scheme = GradingScheme::query()->where('is_default', true)->first()
            ?? GradingScheme::query()->orderBy('name')->first();

        return $scheme
            ? to_route('admin.grading-schemes.edit', $scheme)
            : to_route('admin.grading-schemes.create');
    }

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GradingScheme::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $gradingSchemes = GradingScheme::query()
            ->select(['id', 'name', 'passing_grade', 'decimal_places', 'is_default'])
            ->when($pattern !== null, fn (Builder $query) => $query->where('name', 'like', $pattern))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (GradingScheme $scheme) => [
                'id' => $scheme->id,
                'name' => $scheme->name,
                'passing_grade' => $scheme->passing_grade,
                'decimal_places' => $scheme->decimal_places,
                'is_default' => $scheme->is_default,
            ]);

        return Inertia::render('admin/grading-schemes/index', [
            'gradingSchemes' => $gradingSchemes,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', GradingScheme::class);

        return Inertia::render('admin/grading-schemes/create');
    }

    public function store(StoreGradingSchemeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_default'] = filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data) {
            // ASSUMPTION: at most one default grading scheme (see trait).
            if ($data['is_default']) {
                GradingScheme::query()->where('is_default', true)->update(['is_default' => false]);
            }

            GradingScheme::create($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grading scheme created.')]);

        return to_route('admin.grading-schemes.index');
    }

    public function edit(GradingScheme $gradingScheme): Response
    {
        Gate::authorize('update', $gradingScheme);

        return Inertia::render('admin/grading-schemes/edit', [
            'gradingScheme' => [
                'id' => $gradingScheme->id,
                'name' => $gradingScheme->name,
                'passing_grade' => $gradingScheme->passing_grade,
                'decimal_places' => $gradingScheme->decimal_places,
                'is_default' => $gradingScheme->is_default,
            ],
            // The edit page shows a scheme selector only when this
            // holds more than one scheme (Step C).
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    public function update(UpdateGradingSchemeRequest $request, GradingScheme $gradingScheme): RedirectResponse
    {
        $data = $request->validated();
        $data['is_default'] = filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);

        DB::transaction(function () use ($data, $gradingScheme) {
            if ($data['is_default']) {
                GradingScheme::query()
                    ->where('is_default', true)
                    ->whereKeyNot($gradingScheme->id)
                    ->update(['is_default' => false]);
            }

            $gradingScheme->update($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grading scheme updated.')]);

        return to_route('admin.grading-schemes.index');
    }
}
