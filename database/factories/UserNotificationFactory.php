<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserNotification> */
class UserNotificationFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'type' => 'term_posted', 'title' => 'Term posted', 'body' => 'A term grade was posted.', 'data' => [], 'dedupe_key' => fake()->unique()->uuid()];
    }
}
