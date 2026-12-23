<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /** @param array<int, array{enrollment_id: int, status: string|null, remarks?: string|null}> $rows */
    public function record(ClassOffering $offering, Carbon $date, array $rows, User $by): void
    {
        if ($date->isFuture()) {
            throw new \InvalidArgumentException('Attendance cannot be recorded for a future date.');
        }

        DB::transaction(function () use ($offering, $date, $rows, $by): void {
            foreach ($rows as $row) {
                $key = [
                    'enrollment_id' => $row['enrollment_id'],
                    'class_offering_id' => $offering->id,
                    'attended_on' => $date->toDateString(),
                ];

                if ($row['status'] === null) {
                    AttendanceRecord::query()->where($key)->get()->each->delete();

                    continue;
                }

                $values = [
                    'status' => AttendanceStatus::from($row['status']),
                    'recorded_by' => $by->id,
                ];

                // Keep a stored remark when the caller does not send one.
                if (array_key_exists('remarks', $row)) {
                    $values['remarks'] = $row['remarks'];
                }

                AttendanceRecord::query()->updateOrCreate($key, $values);
            }
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function roster(ClassOffering $offering, Carbon $date): array
    {
        $enrollments = $offering->enrollments()
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->with('student')
            ->orderBy('id')
            ->get();
        $marks = AttendanceRecord::query()
            ->where('class_offering_id', $offering->id)
            ->whereDate('attended_on', $date->toDateString())
            ->get()
            ->keyBy('enrollment_id');

        return $enrollments->map(function (Enrollment $enrollment) use ($marks): array {
            $mark = $marks->get($enrollment->id);

            return [
                'enrollment_id' => $enrollment->id,
                'student_no' => $enrollment->student->student_no,
                'name' => trim($enrollment->student->first_name.' '.$enrollment->student->last_name),
                'status' => $mark?->status?->value,
                'remarks' => $mark?->remarks,
            ];
        })->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function monthSummary(ClassOffering $offering, Carbon $month): array
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();
        $records = AttendanceRecord::query()
            ->where('class_offering_id', $offering->id)
            ->whereBetween('attended_on', [$start, $end])
            ->get()
            ->groupBy('enrollment_id');

        return $offering->enrollments()
            ->where('status', EnrollmentStatus::Enrolled)
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->with('student')
            ->orderBy('id')
            ->get()
            ->map(fn (Enrollment $enrollment): array => [
                'enrollment_id' => $enrollment->id,
                'student_no' => $enrollment->student->student_no,
                'name' => trim($enrollment->student->first_name.' '.$enrollment->student->last_name),
                ...$this->tally($records->get($enrollment->id, collect())),
            ])->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function studentMonthSummary(Enrollment $enrollment, Carbon $month): array
    {
        $enrollment->loadMissing('section', 'semester', 'student');

        if ($enrollment->status !== EnrollmentStatus::Enrolled || ! $enrollment->student->is_active) {
            return [];
        }

        $records = AttendanceRecord::query()
            ->where('enrollment_id', $enrollment->id)
            ->whereBetween('attended_on', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->get()
            ->groupBy('class_offering_id');

        return ClassOffering::query()
            ->where('section_id', $enrollment->section_id)
            ->where('semester_id', $enrollment->semester_id)
            ->with(['subject', 'section'])
            ->get()
            ->map(fn (ClassOffering $offering): array => [
                'class_offering_id' => $offering->id,
                'subject' => $offering->subject->title,
                'section' => $offering->section->code,
                ...$this->tally($records->get($offering->id, collect())),
            ])->sortBy('subject')->values()->all();
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array{present: int, absent: int, late: int, excused: int, counted_days: int, rate: string|null}
     */
    private function tally(Collection $records): array
    {
        $counts = array_fill_keys(array_column(AttendanceStatus::cases(), 'value'), 0);

        foreach ($records as $record) {
            $counts[$record->status->value]++;
        }

        $counted = $counts['present'] + $counts['late'] + $counts['absent'];

        return [
            ...$counts,
            'counted_days' => $counted,
            'rate' => $counted === 0 ? null : $this->percentage($counts['present'] + $counts['late'], $counted),
        ];
    }

    private function percentage(int $numerator, int $denominator): string
    {
        $scaled = bcdiv(bcmul((string) $numerator, '100', 6), (string) $denominator, 6);

        // Add half of one tenth before truncating to one decimal place.
        return bcdiv(bcadd($scaled, '0.05', 6), '1', 1);
    }
}
