<?php

namespace Database\Factories;

use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MessageTemplate> */
class MessageTemplateFactory extends Factory
{
    public function definition(): array
    {
        return ['event' => 'term_posted', 'channel' => 'in_app', 'title' => 'Term posted', 'body' => 'Your term grade is {term_grade}.', 'is_active' => true];
    }
}
