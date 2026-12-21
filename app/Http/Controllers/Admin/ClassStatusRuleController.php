<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClassStatusRulesRequest;
use App\Models\ClassOffering;
use App\Models\StatusRule;
use App\Services\Grading\ClassStatusRuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ClassStatusRuleController extends Controller
{
    public function edit(ClassOffering $classOffering): Response
    {
        Gate::authorize('update', $classOffering);
        $classOffering->load(['subject', 'section']);

        try {
            $scheme = $classOffering->effectiveScheme();
        } catch (RuntimeException) {
            abort(404);
        }

        $defaults = $scheme->statusRules->keyBy('color');
        $overrides = $classOffering->statusRuleOverrides()->get()->keyBy('color');
        $useSchemeDefaults = $overrides->isEmpty();
        $rows = fn ($rules) => array_map(function (string $color) use ($rules) {
            $rule = $rules->get($color);

            return [
                'color' => $color,
                'label' => $rule?->label ?? '',
                'min_score' => $rule?->min_score,
            ];
        }, StatusRule::COLORS);

        return Inertia::render('admin/class-offerings/status-rules', [
            'classOffering' => [
                'id' => $classOffering->id,
                'subject' => $classOffering->subject->code.' · '.$classOffering->subject->title,
                'section' => $classOffering->section->code,
            ],
            'scheme' => ['id' => $scheme->id, 'name' => $scheme->name],
            'use_scheme_defaults' => $useSchemeDefaults,
            'defaults' => $rows($defaults),
            'status_rules' => $rows($useSchemeDefaults ? $defaults : $overrides),
            'update_url' => route('admin.class-offerings.status-rules.update', $classOffering, false),
        ]);
    }

    public function update(UpdateClassStatusRulesRequest $request, ClassOffering $classOffering, ClassStatusRuleService $service): RedirectResponse
    {
        $data = $request->validated();
        $service->saveOverride(
            $classOffering,
            filter_var($data['use_scheme_defaults'], FILTER_VALIDATE_BOOLEAN),
            $data['status_rules'] ?? []
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class status rules updated.')]);

        return to_route('admin.class-offerings.status-rules.edit', $classOffering);
    }
}
