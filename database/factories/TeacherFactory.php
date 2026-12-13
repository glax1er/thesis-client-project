<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        $employeeNo = 'T'.fake()->unique()->numerify('######');

        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::Teacher,
                'username' => Str::lower($employeeNo),
                'email' => null,
                'email_verified_at' => null,
            ]),
            'employee_no' => $employeeNo,
            'full_name' => fake()->name(),
            'contact_no' => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }

    /** Inactive teacher whose login account is inactive too (matches deactivation). */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ])->afterCreating(function (Teacher $teacher) {
            $teacher->user->update(['is_active' => false]);
        });
    }
}
