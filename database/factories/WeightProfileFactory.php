<?php

namespace Database\Factories;

use App\Models\GradeComponent;
use App\Models\GradingScheme;
use App\Models\WeightProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeightProfile>
 */
class WeightProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grading_scheme_id' => GradingScheme::factory(),
            'name' => fake()->unique()->words(2, true),
        ];
    }

    /**
     * Attach the given components (or two fresh ones in the profile's
     * scheme) with weights that total 100.
     *
     * @param  iterable<GradeComponent>  $components
     */
    public function withItems(iterable $components = []): static
    {
        return $this->afterCreating(function (WeightProfile $profile) use ($components) {
            $components = iterator_to_array($components instanceof \Traversable
                ? $components
                : collect($components));

            if ($components === []) {
                $components = [
                    GradeComponent::factory()->create(['grading_scheme_id' => $profile->grading_scheme_id]),
                    GradeComponent::factory()->create(['grading_scheme_id' => $profile->grading_scheme_id]),
                ];
            }

            $components = array_values($components);
            $count = count($components);
            $each = intdiv(10000, $count);
            $last = 10000 - ($each * ($count - 1));

            foreach ($components as $index => $component) {
                $weight = $index === $count - 1 ? $last : $each;
                $profile->components()->attach($component->id, [
                    'weight' => sprintf('%.2f', $weight / 100),
                ]);
            }
        });
    }
}
