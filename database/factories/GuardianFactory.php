<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    public function definition(): array
    {
        $fullName = fake()->name();

        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::Guardian,
                'username' => Str::lower(fake()->unique()->userName()),
                'name' => $fullName,
                'email' => null,
                'email_verified_at' => null,
            ]),
            'full_name' => $fullName,
            'contact_no' => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }

    /** Inactive guardian whose login account is inactive too (matches deactivation). */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ])->afterCreating(function (Guardian $guardian) {
            $guardian->user->update(['is_active' => false]);
        });
    }
}
