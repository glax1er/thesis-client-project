<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-2 years', 'now');

        return [
            'school_year_id' => SchoolYear::factory(),
            'name' => fake()->randomElement(['First Semester', 'Second Semester', 'Summer']),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => (clone $start)->modify('+4 months')->format('Y-m-d'),
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_current' => true,
        ]);
    }
}
