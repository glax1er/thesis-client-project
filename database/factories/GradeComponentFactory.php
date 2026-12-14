<?php

namespace Database\Factories;

use App\Models\GradeComponent;
use App\Models\GradingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeComponent>
 */
class GradeComponentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grading_scheme_id' => GradingScheme::factory(),
            'code' => fake()->unique()->bothify('C##'),
            'name' => fake()->words(2, true),
            'sequence' => fake()->numberBetween(1, 9),
        ];
    }
}
