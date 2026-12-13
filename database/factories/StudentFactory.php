<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        $studentNo = 'S'.fake()->unique()->numerify('######');

        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::Student,
                'username' => Str::lower($studentNo),
                'email' => null,
                'email_verified_at' => null,
            ]),
            'student_no' => $studentNo,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'contact_no' => fake()->phoneNumber(),
            'is_active' => true,
        ];
    }

    /** Inactive student whose login account is inactive too (matches deactivation). */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ])->afterCreating(function (Student $student) {
            $student->user->update(['is_active' => false]);
        });
    }
}
