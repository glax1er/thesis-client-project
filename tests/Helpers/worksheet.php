<?php

use App\Models\ClassOffering;
use App\Models\GradeComponent;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\WeightProfile;

if (! function_exists('worksheetSetup')) {
    function worksheetSetup(array $weights = ['WW' => 20, 'PT' => 50, 'EX' => 30], bool $withProfile = true): array
    {
        $scheme = GradingScheme::factory()->asDefault()->create();
        $term = GradingPeriod::factory()->create(['grading_scheme_id' => $scheme->id, 'name' => 'Term 1', 'sequence' => 1]);
        $profile = WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id]);

        $components = [];
        $sequence = 1;
        foreach ($weights as $code => $weight) {
            $components[$code] = GradeComponent::factory()->create([
                'grading_scheme_id' => $scheme->id, 'code' => $code, 'name' => $code, 'sequence' => $sequence++,
            ]);
            $profile->components()->attach($components[$code]->id, ['weight' => $weight]);
        }

        $teacher = Teacher::factory()->create();
        $subject = Subject::factory()->create(['weight_profile_id' => $withProfile ? $profile->id : null]);
        $semester = Semester::factory()->current()->create();
        $offering = ClassOffering::factory()->create([
            'semester_id' => $semester->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id,
        ]);

        return compact('scheme', 'term', 'profile', 'components', 'teacher', 'offering');
    }
}

if (! function_exists('worksheetUrl')) {
    function worksheetUrl(string $name, array $setup, array $extra = []): string
    {
        return route($name, [$setup['offering'], $setup['term'], ...$extra]);
    }
}
