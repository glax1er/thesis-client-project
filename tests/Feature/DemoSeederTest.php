<?php

use App\Models\ClassOffering;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Teacher;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SchemeSeeder;

it('seeds the demo data and can be run twice without duplicates', function () {
    $this->seed(SchemeSeeder::class);
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Teacher::count())->toBe(2)
        ->and(Student::count())->toBe(8)
        ->and(Enrollment::count())->toBe(8)
        ->and(Guardian::count())->toBe(2)
        ->and(ClassOffering::count())->toBe(3);
});
