<?php

namespace Database\Factories;

use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('SEC-##??'),
            'year_level' => fake()->randomElement(['Grade 11', 'Grade 12']),
            'strand' => null,
            'adviser_id' => Teacher::factory(),
        ];
    }
}
