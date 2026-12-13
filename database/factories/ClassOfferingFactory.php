<?php

namespace Database\Factories;

use App\Models\ClassOffering;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassOffering>
 */
class ClassOfferingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'semester_id' => Semester::factory(),
            'section_id' => Section::factory(),
            'subject_id' => Subject::factory(),
            'teacher_id' => Teacher::factory(),
            'room' => 'Room '.fake()->numberBetween(100, 999),
        ];
    }
}
