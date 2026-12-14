<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWeightProfileRequest;
use App\Http\Requests\Admin\UpdateWeightProfileRequest;
use App\Models\WeightProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WeightProfileController extends Controller
{
    use GradingOptions, ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', WeightProfile::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $weightProfiles = WeightProfile::query()
            ->select(['id', 'grading_scheme_id', 'name'])
            ->with(['scheme:id,name'])
            ->withCount('components')
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('name', 'like', $pattern)
                        ->orWhereHas('scheme', fn (Builder $scheme) => $scheme->where('name', 'like', $pattern));
                });
            })
            ->orderBy('grading_scheme_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (WeightProfile $profile) => [
                'id' => $profile->id,
                'grading_scheme_id' => $profile->grading_scheme_id,
                'name' => $profile->name,
                'scheme_name' => $profile->scheme->name,
                'items_count' => $profile->components_count,
            ]);

        return Inertia::render('admin/weight-profiles/index', [
            'weightProfiles' => $weightProfiles,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', WeightProfile::class);

        return Inertia::render('admin/weight-profiles/create', [
            'schemes' => $this->gradingSchemeOptions(),
            'components' => $this->gradeComponentOptions(),
        ]);
    }

    public function store(StoreWeightProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $profile = WeightProfile::create([
                'grading_scheme_id' => $data['grading_scheme_id'],
                'name' => $data['name'],
            ]);

            $profile->components()->sync($this->syncedItems($data['items']));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Weight profile created.')]);

        return to_route('admin.weight-profiles.index');
    }

    public function edit(WeightProfile $weightProfile): Response
    {
        Gate::authorize('update', $weightProfile);

        $weightProfile->load(['components' => fn ($query) => $query->select([
            'grade_components.id',
            'grade_components.grading_scheme_id',
            'weight_profile_items.weight',
        ])]);

        return Inertia::render('admin/weight-profiles/edit', [
            'weightProfile' => [
                'id' => $weightProfile->id,
                'grading_scheme_id' => $weightProfile->grading_scheme_id,
                'name' => $weightProfile->name,
                'items' => $weightProfile->components->map(fn ($component) => [
                    'grade_component_id' => $component->id,
                    'weight' => $component->pivot->weight,
                ])->all(),
            ],
            'schemes' => $this->gradingSchemeOptions(),
            'components' => $this->gradeComponentOptions(),
        ]);
    }

    public function update(UpdateWeightProfileRequest $request, WeightProfile $weightProfile): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $weightProfile) {
            $weightProfile->update([
                'grading_scheme_id' => $data['grading_scheme_id'],
                'name' => $data['name'],
            ]);

            // Items are saved as a complete set: rows left blank in
            // the form drop their component from the profile.
            $weightProfile->components()->sync($this->syncedItems($data['items']));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Weight profile updated.')]);

        return to_route('admin.weight-profiles.index');
    }

    /**
     * The submitted rows that carry a weight, keyed for sync():
     * component id => pivot attributes. Validation has already
     * guaranteed these total exactly 100.
     *
     * @param  array<int, array{grade_component_id: mixed, weight: mixed}>  $items
     * @return array<int, array{weight: mixed}>
     */
    private function syncedItems(array $items): array
    {
        $synced = [];

        foreach ($items as $item) {
            if (($item['weight'] ?? null) !== null) {
                $synced[(int) $item['grade_component_id']] = ['weight' => $item['weight']];
            }
        }

        return $synced;
    }
}
