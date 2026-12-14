<?php

namespace Database\Factories;

use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingPeriod>
 */
class GradingPeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grading_scheme_id' => GradingScheme::factory(),
            'parent_id' => null,
            'name' => fake()->randomElement(['Prelim', 'Midterm', 'Finals', 'Quarter 1', 'Quarter 2', 'Quarter 3', 'Quarter 4']),
            'sequence' => fake()->numberBetween(1, 4),
            'final_weight' => null,
        ];
    }

    public function childOf(GradingPeriod $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'grading_scheme_id' => $parent->grading_scheme_id,
            'parent_id' => $parent->id,
        ]);
    }
}
