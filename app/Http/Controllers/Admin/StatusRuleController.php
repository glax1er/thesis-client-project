<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStatusRulesRequest;
use App\Models\GradingScheme;
use App\Models\StatusRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StatusRuleController extends Controller
{
    use GradingOptions;

    /** Landing: opens on the default scheme (Step C/D navigation). */
    public function landing(): RedirectResponse
    {
        Gate::authorize('viewAny', GradingScheme::class);

        $scheme = GradingScheme::defaultOrFirst();

        return $scheme
            ? to_route('admin.status-colors.edit', $scheme)
            : to_route('admin.grading-schemes.create');
    }

    public function edit(GradingScheme $gradingScheme): Response
    {
        Gate::authorize('update', $gradingScheme);

        $existing = $gradingScheme->statusRules->keyBy('color');

        // One row per canonical color, in canonical order; colors the
        // scheme has no rule for yet render blank.
        $statusRules = array_map(function (string $color) use ($existing) {
            $rule = $existing->get($color);

            return [
                'color' => $color,
                'label' => $rule?->label ?? '',
                'min_score' => $rule?->min_score,
            ];
        }, StatusRule::COLORS);

        return Inertia::render('admin/status-colors/edit', [
            'scheme' => [
                'id' => $gradingScheme->id,
                'name' => $gradingScheme->name,
                'is_default' => $gradingScheme->is_default,
            ],
            'statusRules' => $statusRules,
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    public function update(UpdateStatusRulesRequest $request, GradingScheme $gradingScheme): RedirectResponse
    {
        $rows = $request->validated()['status_rules'];

        DB::transaction(function () use ($rows, $gradingScheme) {
            foreach ($rows as $row) {
                StatusRule::updateOrCreate(
                    [
                        'grading_scheme_id' => $gradingScheme->id,
                        'color' => $row['color'],
                    ],
                    [
                        'label' => $row['label'],
                        'min_score' => $row['min_score'],
                    ]
                );
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status colors updated.')]);

        return to_route('admin.status-colors.edit', $gradingScheme);
    }
}
