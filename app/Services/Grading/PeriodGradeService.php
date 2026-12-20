<?php

namespace App\Services\Grading;

use App\Exceptions\IncompleteGradesException;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\PeriodGrade;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PeriodGradeService
{
    public function __construct(private GradeCalculator $calculator) {}

    public function recompute(ClassPeriod $classPeriod, Enrollment $enrollment): PeriodGrade
    {
        $this->assertEditable($classPeriod);

        return DB::transaction(function () use ($classPeriod, $enrollment) {
            $existing = PeriodGrade::where('class_period_id', $classPeriod->id)
                ->where('enrollment_id', $enrollment->id)
                ->lockForUpdate()
                ->first();

            if ($existing?->is_posted) {
                return $existing;
            }

            return $this->save(
                $classPeriod,
                $enrollment,
                $this->calculator->calculate($classPeriod, $enrollment)
            );
        });
    }

    public function recomputeAll(ClassPeriod $classPeriod): void
    {
        $this->assertEditable($classPeriod);

        foreach ($this->enrollmentsFor($classPeriod) as $enrollment) {
            $this->recompute($classPeriod, $enrollment);
        }
    }

    private function assertEditable(ClassPeriod $classPeriod): void
    {
        $status = $classPeriod->fresh()->status;

        if ($status->isLocked()) {
            throw new DomainException('This class period is approved and locked.');
        }

        if (! $status->isEditable()) {
            throw new DomainException('This class period has been submitted and can no longer be edited.');
        }
    }

    public function post(ClassPeriod $classPeriod, User $user): int
    {
        $this->assertNotLocked($classPeriod);

        return DB::transaction(function () use ($classPeriod, $user) {
            $results = [];
            $incomplete = [];

            foreach ($this->enrollmentsFor($classPeriod) as $enrollment) {
                $result = $this->calculator->calculate($classPeriod, $enrollment);
                $results[] = [$enrollment, $result];

                if (! $result->isComplete) {
                    $incomplete[] = $enrollment->student->student_no.' '.$enrollment->student->last_name;
                }
            }

            if ($incomplete !== []) {
                throw new IncompleteGradesException($incomplete);
            }

            $posted = 0;

            foreach ($results as [$enrollment, $result]) {
                $existing = PeriodGrade::where('class_period_id', $classPeriod->id)
                    ->where('enrollment_id', $enrollment->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing?->is_posted) {
                    continue;
                }

                $this->save($classPeriod, $enrollment, $result, [
                    'is_posted' => true,
                    'posted_at' => now(),
                    'posted_by' => $user->id,
                ]);
                $posted++;
            }

            return $posted;
        });
    }

    private function save(ClassPeriod $classPeriod, Enrollment $enrollment, GradeResult $result, array $extra = []): PeriodGrade
    {
        return PeriodGrade::updateOrCreate(
            ['class_period_id' => $classPeriod->id, 'enrollment_id' => $enrollment->id],
            [
                'total_grade' => $result->totalGrade,
                'initial_grade' => $result->initialGrade,
                'numeric_equivalent' => $result->numericEquivalent,
                'descriptive_equivalent' => $result->descriptiveEquivalent,
                'status_color' => $result->statusColor,
                'status_label' => $result->statusLabel,
                'breakdown' => $result->breakdown,
                'computed_at' => now(),
            ] + $extra
        );
    }

    private function enrollmentsFor(ClassPeriod $classPeriod)
    {
        return $classPeriod->classOffering()->firstOrFail()
            ->enrollments()
            ->with('student')
            ->orderBy('id')
            ->get();
    }

    private function assertNotLocked(ClassPeriod $classPeriod): void
    {
        if ($classPeriod->fresh()->status->isLocked()) {
            throw new DomainException('This class period is approved and locked.');
        }
    }
}
