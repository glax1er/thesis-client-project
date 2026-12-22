<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        MessageTemplate::updateOrCreate(
            ['event' => 'term_posted', 'channel' => 'in_app'],
            ['title' => '{subject} {term} posted', 'body' => '{student_name} received {term_grade} in {subject}, {section} ({term}). Status: {status_label}. Suggested support: {actions}.', 'is_active' => true],
        );
        MessageTemplate::updateOrCreate(
            ['event' => 'term_posted', 'channel' => 'sms'],
            ['title' => null, 'body' => 'SPMS: {student_name}, {subject} {term}: {term_grade} ({status_label}); support: {actions}.', 'is_active' => true],
        );
    }
}
