<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\ClassOffering;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceRecord> */
class AttendanceRecordFactory extends Factory
{
    protected $model = AttendanceRecord::class;

    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'class_offering_id' => ClassOffering::factory(),
            'attended_on' => fake()->dateTimeBetween('-1 month', 'today')->format('Y-m-d'),
            'status' => fake()->randomElement(AttendanceStatus::cases()),
            'remarks' => null,
            'recorded_by' => null,
        ];
    }
}
