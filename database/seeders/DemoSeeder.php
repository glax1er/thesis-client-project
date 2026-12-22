<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Enums\YearLevel;
use App\Models\ClassOffering;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WeightProfile;
use Illuminate\Database\Seeder;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Demo data for trying the teacher worksheet by hand. DEVELOPMENT ONLY:
 * it refuses to run outside local/testing. Idempotent: running it twice
 * creates no duplicates. Accounts are listed in docs/demo-accounts.md.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'demo-password-1';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $core = WeightProfile::where('name', 'Core and academic electives')->first();
        $immersion = WeightProfile::where('name', 'Work Immersion')->first();

        if ($core === null || $immersion === null) {
            $this->command?->warn('DemoSeeder skipped: run SchemeSeeder first.');

            return;
        }

        $year = SchoolYear::firstOrCreate(
            ['name' => '2026-2027'],
            ['is_current' => ! SchoolYear::where('is_current', true)->exists()]
        );

        $semester = Semester::firstOrCreate(
            ['school_year_id' => $year->id, 'name' => 'First Semester'],
            ['is_current' => ! Semester::where('school_year_id', $year->id)->where('is_current', true)->exists()]
        );

        $teacher1 = $this->teacher('teacher1', 'TEACHER1', 'Demo Teacher One');
        $teacher2 = $this->teacher('teacher2', 'TEACHER2', 'Demo Teacher Two');

        $section = Section::firstOrCreate(
            ['code' => 'STEM 11A'],
            ['year_level' => YearLevel::Grade11->value, 'strand' => 'STEM', 'adviser_id' => $teacher1->id]
        );

        $students = collect([
            ['Santos', 'Maria'], ['Reyes', 'Juan'], ['Cruz', 'Ana'], ['Garcia', 'Luis'],
            ['Ramos', 'Sofia'], ['Mendoza', 'Carlo'], ['Torres', 'Bea'], ['Flores', 'Miguel'],
        ])->map(function (array $name, int $index) use ($section, $semester) {
            [$last, $first] = $name;
            $number = sprintf('DEMO-2026-%03d', $index + 1);

            $user = $this->account(Str::lower($number), "{$first} {$last}", UserRole::Student);

            $student = Student::firstOrCreate(
                ['user_id' => $user->id],
                ['student_no' => $number, 'first_name' => $first, 'last_name' => $last, 'is_active' => true]
            );

            Enrollment::firstOrCreate(
                ['student_id' => $student->id, 'semester_id' => $semester->id],
                ['section_id' => $section->id, 'status' => EnrollmentStatus::Enrolled]
            );

            return $student;
        });

        $offerings = [];
        foreach ([
            ['demoparent1', 'Demo Parent One', [0, 1], 'Mother'],
            ['demoparent2', 'Demo Parent Two', [2], 'Father'],
        ] as [$username, $name, $childIndexes, $relationship]) {
            $user = $this->account($username, $name, UserRole::Guardian);

            $guardian = Guardian::firstOrCreate(
                ['user_id' => $user->id],
                ['full_name' => $name, 'contact_no' => '09170000000', 'is_active' => true]
            );

            foreach ($childIndexes as $index) {
                $guardian->students()->syncWithoutDetaching([
                    $students[$index]->id => ['relationship' => $relationship],
                ]);
            }
        }

        foreach ([
            ['DEMO-CORE', 'Core demo subject', $core, $teacher1, 'Room 101'],
            ['DEMO-WI', 'Work Immersion demo', $immersion, $teacher1, 'Room 102'],
            ['DEMO-CORE-2', 'Core demo subject 2', $core, $teacher2, 'Room 103'],
        ] as [$code, $title, $profile, $teacher, $room]) {
            $subject = Subject::firstOrCreate(
                ['code' => $code],
                ['title' => $title, 'is_active' => true, 'weight_profile_id' => $profile->id]
            );

            $offerings[$code] = ClassOffering::firstOrCreate(
                ['semester_id' => $semester->id, 'section_id' => $section->id, 'subject_id' => $subject->id],
                ['teacher_id' => $teacher->id, 'room' => $room]
            );
        }

        $schoolDays = [];
        $day = Carbon::today();
        while (count($schoolDays) < 10) {
            if (! $day->isWeekend()) {
                $schoolDays[] = $day->copy();
            }
            $day->subDay();
        }
        $schoolDays = array_reverse($schoolDays);
        $statusPattern = [
            AttendanceStatus::Present, AttendanceStatus::Present, AttendanceStatus::Present,
            AttendanceStatus::Late, AttendanceStatus::Absent, AttendanceStatus::Excused,
            AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Present,
            AttendanceStatus::Absent,
        ];
        foreach ($students as $studentIndex => $student) {
            $enrollment = Enrollment::query()->where('student_id', $student->id)
                ->where('semester_id', $semester->id)->firstOrFail();
            foreach ($schoolDays as $dayIndex => $schoolDay) {
                AttendanceRecord::firstOrCreate([
                    'enrollment_id' => $enrollment->id,
                    'class_offering_id' => $offerings['DEMO-CORE']->id,
                    'attended_on' => $schoolDay->toDateString(),
                ], [
                    'status' => $statusPattern[($dayIndex + $studentIndex) % count($statusPattern)],
                    'remarks' => null,
                    'recorded_by' => $teacher1->user_id,
                ]);
            }
        }
    }

    private function account(string $username, string $name, UserRole $role): User
    {
        return User::firstOrCreate(
            ['username' => $username],
            ['name' => $name, 'password' => self::PASSWORD, 'role' => $role, 'is_active' => true]
        );
    }

    private function teacher(string $username, string $employeeNo, string $name): Teacher
    {
        $user = $this->account($username, $name, UserRole::Teacher);

        return Teacher::firstOrCreate(
            ['user_id' => $user->id],
            ['employee_no' => $employeeNo, 'full_name' => $name, 'is_active' => true]
        );
    }
}
