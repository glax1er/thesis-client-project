<?php

use App\Enums\ClassPeriodStatus;
use App\Enums\UserRole;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

function subjectLoadTerms(GradingScheme $scheme): Collection
{
    return collect(['Term 1', 'Term 2', 'Term 3'])->map(
        fn (string $name, int $index) => GradingPeriod::factory()->create([
            'grading_scheme_id' => $scheme->id,
            'name' => $name,
            'sequence' => $index + 1,
        ])
    );
}

it('shows only the teacher\'s own classes with student counts and term badges', function () {
    $scheme = GradingScheme::factory()->asDefault()->create();
    $terms = subjectLoadTerms($scheme);
    $semester = Semester::factory()->current()->create();
    $teacher = Teacher::factory()->create();
    $section = Section::factory()->create();

    $mine = ClassOffering::factory()->create([
        'semester_id' => $semester->id, 'section_id' => $section->id, 'teacher_id' => $teacher->id,
    ]);
    ClassOffering::factory()->create(['semester_id' => $semester->id]);

    Enrollment::factory()->count(2)->create(['section_id' => $section->id, 'semester_id' => $semester->id]);
    Enrollment::factory()->create([
        'section_id' => $section->id,
        'semester_id' => $semester->id,
        'student_id' => Student::factory()->inactive(),
    ]);

    ClassPeriod::create([
        'class_offering_id' => $mine->id,
        'grading_period_id' => $terms[1]->id,
        'status' => ClassPeriodStatus::Draft,
    ]);

    $this->actingAs($teacher->user)->get(route('teacher.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teacher/subject-load')
            ->where('selectedSemesterId', $semester->id)
            ->has('classes', 1)
            ->where('classes.0.id', $mine->id)
            ->where('classes.0.section', $section->code)
            ->where('classes.0.student_count', 2)
            ->has('classes.0.terms', 3)
            ->where('classes.0.terms.0.name', 'Term 1')
            ->where('classes.0.terms.0.status', 'not_started')
            ->where('classes.0.terms.1.status', 'draft')
        );
});

it('defaults to the current semester and lets the teacher switch', function () {
    $teacher = Teacher::factory()->create();
    $current = Semester::factory()->current()->create();
    $older = Semester::factory()->create();
    ClassOffering::factory()->create(['semester_id' => $current->id, 'teacher_id' => $teacher->id]);
    ClassOffering::factory()->create(['semester_id' => $older->id, 'teacher_id' => $teacher->id]);

    $this->actingAs($teacher->user)->get(route('teacher.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('semesters', 2)
            ->where('selectedSemesterId', $current->id)
        );

    $this->actingAs($teacher->user)->get(route('teacher.home', ['semester' => $older->id]))
        ->assertInertia(fn (Assert $page) => $page->where('selectedSemesterId', $older->id));
});

it('ignores a semester where the teacher has no classes', function () {
    $teacher = Teacher::factory()->create();
    $current = Semester::factory()->current()->create();
    $foreign = Semester::factory()->create();
    ClassOffering::factory()->create(['semester_id' => $current->id, 'teacher_id' => $teacher->id]);
    ClassOffering::factory()->create(['semester_id' => $foreign->id]);

    $this->actingAs($teacher->user)->get(route('teacher.home', ['semester' => $foreign->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedSemesterId', $current->id)
            ->has('classes', 1)
        );
});

it('shows no terms when no grading scheme resolves', function () {
    $teacher = Teacher::factory()->create();
    $semester = Semester::factory()->current()->create();
    ClassOffering::factory()->create(['semester_id' => $semester->id, 'teacher_id' => $teacher->id]);

    $this->actingAs($teacher->user)->get(route('teacher.home'))
        ->assertInertia(fn (Assert $page) => $page->has('classes.0.terms', 0));
});

it('shows an empty page to a teacher with no classes or no profile', function () {
    $teacher = Teacher::factory()->create();
    $noProfile = User::factory()->create(['role' => UserRole::Teacher]);

    $this->actingAs($teacher->user)->get(route('teacher.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('classes', 0)->has('semesters', 0)->where('selectedSemesterId', null)->where('hasProfile', true)
        );

    $this->actingAs($noProfile)->get(route('teacher.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('classes', 0)->where('hasProfile', false));
});

it('keeps other roles and guests off the subject load', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('teacher.home'))->assertForbidden();
})->with([UserRole::Admin, UserRole::Student, UserRole::Guardian]);

it('sends guests to login', function () {
    $this->get(route('teacher.home'))->assertRedirect('/login');
});
