<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Idempotent: the whole seed can
     * be re-run without duplicating the test user or the SHS rulebook
     * (SchemeSeeder).
     */
    public function run(): void
    {
        $attributes = User::factory()->make()->getAttributes();
        unset($attributes['id']);

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            array_merge($attributes, [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ])
        );

        $this->call(SchemeSeeder::class);

        $this->call(NotificationTemplateSeeder::class);

        $this->call(DemoSeeder::class);
    }
}
