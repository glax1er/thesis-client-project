<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInterventionTypeRequest;
use App\Http\Requests\Admin\UpdateInterventionSuggestionsRequest;
use App\Http\Requests\Admin\UpdateInterventionTypeRequest;
use App\Models\GradingScheme;
use App\Models\InterventionType;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InterventionController extends Controller
{
    use GradingOptions;

    /** Landing: opens on the default scheme (Step C/D navigation). */
    public function landing(): RedirectResponse
    {
        Gate::authorize('viewAny', GradingScheme::class);

        $scheme = GradingScheme::defaultOrFirst();

        return $scheme
            ? to_route('admin.interventions.edit', $scheme)
            : to_route('admin.grading-schemes.create');
    }

    public function edit(GradingScheme $gradingScheme): Response
    {
        Gate::authorize('update', $gradingScheme);

        $types = InterventionType::query()
            ->select(['id', 'name', 'description', 'is_active'])
            ->orderBy('name')
            ->get();

        $gradingScheme->load(['statusRules.interventionTypes:id,name']);

        return Inertia::render('admin/interventions/edit', [
            'scheme' => [
                'id' => $gradingScheme->id,
                'name' => $gradingScheme->name,
                'is_default' => $gradingScheme->is_default,
            ],
            'types' => $types->map(fn (InterventionType $type) => [
                'id' => $type->id,
                'name' => $type->name,
                'description' => $type->description,
                'is_active' => $type->is_active,
            ])->all(),
            // Only active types can be suggested (checkbox choices).
            'activeTypes' => $types->where('is_active', true)->map(fn (InterventionType $type) => [
                'id' => $type->id,
                'name' => $type->name,
            ])->values()->all(),
            'statusRules' => $gradingScheme->statusRules
                ->sortByDesc('min_score')
                ->map(fn ($rule) => [
                    'id' => $rule->id,
                    'color' => $rule->color,
                    'label' => $rule->label,
                    'suggestion_ids' => $rule->interventionTypes->pluck('id')->all(),
                ])
                ->values()
                ->all(),
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    /** Sync the per-color suggestion checkboxes for this scheme. */
    public function updateSuggestions(UpdateInterventionSuggestionsRequest $request, GradingScheme $gradingScheme): RedirectResponse
    {
        $suggestions = $request->validated()['suggestions'] ?? [];

        DB::transaction(function () use ($suggestions, $gradingScheme) {
            foreach ($gradingScheme->statusRules as $rule) {
                $before = $rule->interventionTypes()->pluck('intervention_types.id')->sort()->values()->all();
                $changes = $rule->interventionTypes()->sync($suggestions[$rule->id] ?? []);

                if ($changes['attached'] !== [] || $changes['detached'] !== []) {
                    $after = $rule->interventionTypes()->pluck('intervention_types.id')->sort()->values()->all();
                    app(AuditLogger::class)->record('updated', $rule, ['intervention_type_ids' => $before], ['intervention_type_ids' => $after]);
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intervention suggestions updated.')]);

        return to_route('admin.interventions.edit', $gradingScheme);
    }

    public function store(StoreInterventionTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        InterventionType::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intervention type created.')]);

        return back();
    }

    public function updateType(UpdateInterventionTypeRequest $request, InterventionType $interventionType): RedirectResponse
    {
        $data = $request->validated();

        $interventionType->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Intervention type updated.')]);

        return back();
    }
}
