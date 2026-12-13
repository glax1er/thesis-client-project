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
            'year_level' => 'Grade '.fake()->numberBetween(1, 12),
            'adviser_id' => Teacher::factory(),
        ];
    }
}
