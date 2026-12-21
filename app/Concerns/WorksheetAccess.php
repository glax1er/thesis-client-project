<?php

namespace App\Concerns;

use App\Enums\ClassPeriodStatus;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\WeightProfile;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

trait WorksheetAccess
{
    /** @return array{0: GradingScheme, 1: ?WeightProfile} */
    public function resolve(ClassOffering $offering, GradingPeriod $term): array
    {
        Gate::authorize('teach', $offering);

        try {
            $scheme = $offering->effectiveScheme();
        } catch (RuntimeException) {
            abort(404);
        }

        // Decision 18: a class uses the top-level periods of its effective scheme.
        abort_unless((int) $term->grading_scheme_id === (int) $scheme->id && $term->parent_id === null, 404);

        try {
            $profile = $offering->effectiveWeightProfile();
        } catch (RuntimeException) {
            $profile = null;
        }

        return [$scheme, $profile];
    }

    /** @return array{0: ClassPeriod, 1: WeightProfile} */
    public function editablePeriod(ClassOffering $offering, GradingPeriod $term): array
    {
        [, $profile] = $this->resolve($offering, $term);
        abort_if($profile === null, 403, 'This class has no usable weight profile.');

        $period = ClassPeriod::firstOrCreate([
            'class_offering_id' => $offering->id,
            'grading_period_id' => $term->id,
        ])->fresh();

        abort_unless($period->status->isEditable(), 403, 'This term can no longer be edited.');

        return [$period, $profile];
    }
}