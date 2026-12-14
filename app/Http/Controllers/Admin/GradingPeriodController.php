<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGradingPeriodRequest;
use App\Http\Requests\Admin\UpdateGradingPeriodRequest;
use App\Models\GradingPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GradingPeriodController extends Controller
{
    use GradingOptions, ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', GradingPeriod::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $gradingPeriods = GradingPeriod::query()
            ->select(['id', 'grading_scheme_id', 'parent_id', 'name', 'sequence', 'final_weight'])
            ->with([
                'scheme:id,name',
                'parent:id,name',
            ])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('name', 'like', $pattern)
                        ->orWhereHas('scheme', fn (Builder $scheme) => $scheme->where('name', 'like', $pattern))
                        ->orWhereHas('parent', fn (Builder $parent) => $parent->where('name', 'like', $pattern));
                });
            })
            ->orderBy('grading_scheme_id')
            ->orderBy('sequence')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(function (GradingPeriod $period) {
                return [
                    'id' => $period->id,
                    'grading_scheme_id' => $period->grading_scheme_id,
                    'parent_id' => $period->parent_id,
                    'name' => $period->name,
                    'sequence' => $period->sequence,
                    'final_weight' => $period->final_weight,
                    'scheme_name' => $period->scheme->name,
                    'parent_name' => $period->parent?->name,
                    'depth' => $this->depthOf($period),
                ];
            });

        return Inertia::render('admin/grading-periods/index', [
            'gradingPeriods' => $gradingPeriods,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', GradingPeriod::class);

        return Inertia::render('admin/grading-periods/create', [
            'schemes' => $this->gradingSchemeOptions(),
            'periods' => $this->gradingPeriodOptions(),
        ]);
    }

    public function store(StoreGradingPeriodRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['final_weight'] = $data['final_weight'] ?? null;

        GradingPeriod::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grading period created.')]);

        return to_route('admin.grading-periods.index');
    }

    public function edit(GradingPeriod $gradingPeriod): Response
    {
        Gate::authorize('update', $gradingPeriod);

        $gradingPeriod->load('scheme:id,name');

        return Inertia::render('admin/grading-periods/edit', [
            'gradingPeriod' => [
                'id' => $gradingPeriod->id,
                'grading_scheme_id' => $gradingPeriod->grading_scheme_id,
                'parent_id' => $gradingPeriod->parent_id,
                'name' => $gradingPeriod->name,
                'sequence' => $gradingPeriod->sequence,
                'final_weight' => $gradingPeriod->final_weight,
                'scheme_name' => $gradingPeriod->scheme->name,
            ],
            'schemes' => $this->gradingSchemeOptions(),
            'periods' => $this->gradingPeriodOptions(),
            // The form hides these from the parent dropdown so a period
            // can never be placed under itself or its own descendants.
            'excludedPeriodIds' => [$gradingPeriod->id, ...$this->descendantIds($gradingPeriod)],
        ]);
    }

    public function update(UpdateGradingPeriodRequest $request, GradingPeriod $gradingPeriod): RedirectResponse
    {
        $data = $request->validated();
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['final_weight'] = $data['final_weight'] ?? null;

        $gradingPeriod->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grading period updated.')]);

        return to_route('admin.grading-periods.index');
    }

    /**
     * How deep this period sits in its scheme's nesting (0 = top level),
     * for indenting the index list. Walks the parent chain; settings
     * data is small, so a per-row walk is fine.
     */
    private function depthOf(GradingPeriod $period): int
    {
        $depth = 0;
        $parentId = $period->parent_id;
        $seen = [$period->id => true];

        while ($parentId !== null && ! isset($seen[$parentId])) {
            $seen[$parentId] = true;
            $depth++;
            $parentId = GradingPeriod::query()
                ->whereKey($parentId)
                ->value('parent_id');
        }

        return $depth;
    }

    /** @return int[] ids of every period nested under $period, at any depth */
    private function descendantIds(GradingPeriod $period): array
    {
        $ids = [];
        $queue = [$period->id];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            $childIds = GradingPeriod::query()
                ->where('parent_id', $currentId)
                ->pluck('id')
                ->all();

            foreach ($childIds as $childId) {
                $ids[] = (int) $childId;
                $queue[] = (int) $childId;
            }
        }

        return $ids;
    }
}
