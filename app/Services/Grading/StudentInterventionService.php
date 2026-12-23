<?php

namespace App\Services\Grading;

use App\Enums\ClassPeriodStatus;
use App\Models\ClassPeriod;
use App\Models\PeriodGrade;
use App\Models\StudentIntervention;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentInterventionService
{
    public function replace(ClassPeriod $classPeriod, PeriodGrade $periodGrade, User $user, array $items): void
    {
        DB::transaction(function () use ($classPeriod, $periodGrade, $user, $items) {
            $lockedPeriod = ClassPeriod::query()->lockForUpdate()->findOrFail($classPeriod->id);
            if ($lockedPeriod->status === ClassPeriodStatus::Approved) {
                throw new DomainException('Interventions cannot be edited after approval.');
            }

            $grade = PeriodGrade::query()
                ->where('class_period_id', $lockedPeriod->id)
                ->whereKey($periodGrade->id)
                ->firstOrFail();
            $scheme = $lockedPeriod->classOffering->effectiveScheme();
            $suggestions = $scheme->statusRules()
                ->where('color', $grade->status_color)
                ->with(['interventionTypes' => fn ($query) => $query->where('is_active', true)])
                ->first()?->interventionTypes->pluck('id')->all() ?? [];
            $selectedIds = array_map(fn ($item) => (int) $item['intervention_type_id'], $items);

            if (array_diff($selectedIds, $suggestions) !== []) {
                throw ValidationException::withMessages([
                    'items' => 'Only active actions suggested for this student status can be selected.',
                ]);
            }

            StudentIntervention::query()
                ->where('period_grade_id', $grade->id)
                ->when($selectedIds !== [], fn ($query) => $query->whereNotIn('intervention_type_id', $selectedIds))
                ->get()
                ->each->delete();

            foreach ($items as $item) {
                StudentIntervention::updateOrCreate(
                    ['period_grade_id' => $grade->id, 'intervention_type_id' => $item['intervention_type_id']],
                    ['remarks' => $item['remarks'] ?? null, 'recorded_by' => $user->id]
                );
            }
        });
    }
}
