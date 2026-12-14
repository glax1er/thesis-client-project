<?php

use App\Enums\UserRole;
use App\Models\ClassOffering;
use App\Models\GradingScheme;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Models\WeightProfile;
use Inertia\Testing\AssertableInertia as Assert;

function offeringAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function offeringPayload(array $overrides = []): array
{
    if (! isset($overrides['semester_id'])) {
        $overrides['semester_id'] = Semester::factory()->create([
            'name' => fake()->randomElement(['First Semester', 'Second Semester', 'Summer']),
        ])->id;
    }
    if (! isset($overrides['section_id'])) {
        $overrides['section_id'] = Section::factory()->create()->id;
    }
    if (! isset($overrides['subject_id'])) {
        $overrides['subject_id'] = Subject::factory()->create()->id;
    }
    if (! array_key_exists('teacher_id', $overrides)) {
        $overrides['teacher_id'] = Teacher::factory()->create()->id;
    }

    return array_merge([
        'room' => 'Room 101',
    ], $overrides);
}

it('sends guests to login for class offerings', function () {
    $this->get(route('admin.class-offerings.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every class offering action', function (UserRole $role) {
    $offering = ClassOffering::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.class-offerings.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.class-offerings.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.class-offerings.store'), offeringPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.class-offerings.edit', $offering))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.class-offerings.update', $offering), [
        'semester_id' => $offering->semester_id,
        'section_id' => $offering->section_id,
        'subject_id' => $offering->subject_id,
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists class offerings with subject, section, semester and teacher, 15 per page', function () {
    $admin = offeringAdmin();
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    $semester = Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester']);
    $section = Section::factory()->create(['code' => 'RIZAL-7']);
    $subject = Subject::factory()->create(['code' => 'MATH7', 'title' => 'Mathematics 7']);
    $teacher = Teacher::factory()->create(['full_name' => 'Ana Santos']);
    ClassOffering::factory()->create([
        'semester_id' => $semester->id,
        'section_id' => $section->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'room' => 'Room 101',
    ]);
    ClassOffering::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.class-offerings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/class-offerings/index')
            ->has('classOfferings.data', 15)
            ->where('classOfferings.per_page', 15)
            ->where('classOfferings.total', 16)
            ->where('classOfferings.last_page', 2)
        );

    // Isolate the known offering and check its display fields.
    $this->actingAs($admin)
        ->get(route('admin.class-offerings.index', ['search' => 'Mathematics 7']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('classOfferings.data', 1)
            ->where('classOfferings.data.0.subject.title', 'Mathematics 7')
            ->where('classOfferings.data.0.section.code', 'RIZAL-7')
            ->where('classOfferings.data.0.semester.school_year_name', '2026-2027')
            ->where('classOfferings.data.0.teacher.full_name', 'Ana Santos')
        );
});

it('searches class offerings by subject, section, teacher or room', function () {
    $admin = offeringAdmin();
    $subject = Subject::factory()->create(['code' => 'MATH7', 'title' => 'Mathematics 7']);
    $section = Section::factory()->create(['code' => 'RIZAL-7']);
    $teacher = Teacher::factory()->create(['full_name' => 'Ana Santos']);
    ClassOffering::factory()->create([
        'subject_id' => $subject->id,
        'section_id' => $section->id,
        'teacher_id' => $teacher->id,
        'room' => 'Room 101',
    ]);
    ClassOffering::factory()->create(['room' => 'Room 202']);

    foreach (['Mathematics', 'MATH7', 'RIZAL', 'Santos', 'Room 101'] as $term) {
        $this->actingAs($admin)
            ->get(route('admin.class-offerings.index', ['search' => $term]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('classOfferings.data', 1)
                ->where('classOfferings.data.0.room', 'Room 101')
            );
    }
});

it('shows the class offering create page with options and only active subjects', function () {
    $active = Subject::factory()->create(['code' => 'MATH7', 'title' => 'Mathematics 7', 'is_active' => true]);
    Subject::factory()->inactive()->create(['code' => 'OLD1', 'title' => 'Retired Subject']);

    $this->actingAs(offeringAdmin())
        ->get(route('admin.class-offerings.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/class-offerings/create')
            ->has('semesters')
            ->has('sections')
            ->has('teachers')
            ->has('subjects', 1)
            ->where('subjects.0.code', 'MATH7')
        );
});

it('creates a class offering with and without a teacher', function () {
    $payload = offeringPayload();

    $this->actingAs(offeringAdmin())
        ->post(route('admin.class-offerings.store'), $payload)
        ->assertRedirect(route('admin.class-offerings.index'));

    $this->actingAs(offeringAdmin())
        ->post(route('admin.class-offerings.store'), offeringPayload(['teacher_id' => null, 'room' => null]))
        ->assertRedirect(route('admin.class-offerings.index'));

    expect(ClassOffering::where('semester_id', $payload['semester_id'])->first()?->teacher_id)
        ->toBe($payload['teacher_id'])
        ->and(ClassOffering::count())->toBe(2)
        ->and(ClassOffering::whereNotNull('id')->whereNull('teacher_id')->whereNull('room')->exists())->toBeTrue();
});

it('rejects a duplicate semester + section + subject offering on create', function () {
    $offering = ClassOffering::factory()->create();

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), [
            'semester_id' => $offering->semester_id,
            'section_id' => $offering->section_id,
            'subject_id' => $offering->subject_id,
            'teacher_id' => Teacher::factory()->create()->id,
            'room' => 'Room 999',
        ])
        ->assertSessionHasErrors('subject_id');
});

it('rejects nonexistent semester, section, subject or teacher', function () {
    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['semester_id' => 999999]))
        ->assertSessionHasErrors('semester_id');

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['section_id' => 999999]))
        ->assertSessionHasErrors('section_id');

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['subject_id' => 999999]))
        ->assertSessionHasErrors('subject_id');

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['teacher_id' => 999999]))
        ->assertSessionHasErrors('teacher_id');
});

it('shows the class offering edit page, keeping a deactivated current subject selectable', function () {
    $subject = Subject::factory()->inactive()->create(['code' => 'MATH7', 'title' => 'Mathematics 7']);
    $offering = ClassOffering::factory()->create(['subject_id' => $subject->id]);

    $this->actingAs(offeringAdmin())
        ->get(route('admin.class-offerings.edit', $offering))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/class-offerings/edit')
            ->where('classOffering.id', $offering->id)
            ->where('classOffering.subject_id', $subject->id)
            ->has('subjects')
            ->where('subjects.0.code', 'MATH7')
            ->has('semesters')
            ->has('sections')
            ->has('teachers')
            ->missing('classOfferings')
        );
});

it('updates a class offering, including clearing the teacher', function () {
    $offering = ClassOffering::factory()->create(['room' => 'Room 101']);
    $newTeacher = Teacher::factory()->create(['full_name' => 'New Teacher']);

    $this->actingAs(offeringAdmin())
        ->patch(route('admin.class-offerings.update', $offering), [
            'semester_id' => $offering->semester_id,
            'section_id' => $offering->section_id,
            'subject_id' => $offering->subject_id,
            'teacher_id' => $newTeacher->id,
            'room' => 'Room 303',
        ])
        ->assertRedirect(route('admin.class-offerings.index'));

    expect($offering->fresh()->teacher_id)->toBe($newTeacher->id)
        ->and($offering->fresh()->room)->toBe('Room 303');

    $this->actingAs(offeringAdmin())
        ->patch(route('admin.class-offerings.update', $offering), [
            'semester_id' => $offering->semester_id,
            'section_id' => $offering->section_id,
            'subject_id' => $offering->subject_id,
            'teacher_id' => null,
        ])
        ->assertRedirect(route('admin.class-offerings.index'));

    expect($offering->fresh()->teacher_id)->toBeNull();
});

it('rejects updating an offering into a duplicate semester + section + subject', function () {
    $other = ClassOffering::factory()->create();
    $offering = ClassOffering::factory()->create();

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.edit', $offering))
        ->patch(route('admin.class-offerings.update', $offering), [
            'semester_id' => $other->semester_id,
            'section_id' => $other->section_id,
            'subject_id' => $other->subject_id,
        ])
        ->assertSessionHasErrors('subject_id');
});

it('shows grading scheme and weight profile options on the offering create and edit pages', function () {
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    $profile = WeightProfile::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Standard',
    ]);
    $offering = ClassOffering::factory()->create();

    $this->actingAs(offeringAdmin())
        ->get(route('admin.class-offerings.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradingSchemes', 1)
            ->where('gradingSchemes.0.name', 'K-12 Quarterly')
            ->has('weightProfiles', 1)
            ->where('weightProfiles.0.name', 'Standard')
        );

    $this->actingAs(offeringAdmin())
        ->get(route('admin.class-offerings.edit', $offering))
        ->assertInertia(fn (Assert $page) => $page
            ->where('classOffering.grading_scheme_id', null)
            ->where('classOffering.weight_profile_id', null)
            ->has('gradingSchemes', 1)
            ->has('weightProfiles', 1)
        );
});

it('creates an offering with a grading scheme and a matching weight profile', function () {
    $scheme = GradingScheme::factory()->create();
    $profile = WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id]);

    $this->actingAs(offeringAdmin())
        ->post(route('admin.class-offerings.store'), offeringPayload([
            'grading_scheme_id' => $scheme->id,
            'weight_profile_id' => $profile->id,
        ]))
        ->assertRedirect(route('admin.class-offerings.index'));

    $offering = ClassOffering::firstOrFail();
    expect($offering->grading_scheme_id)->toBe($scheme->id)
        ->and($offering->weight_profile_id)->toBe($profile->id);
});

it('rejects a weight profile from a different scheme than the chosen grading scheme', function () {
    $scheme = GradingScheme::factory()->create();
    $otherProfile = WeightProfile::factory()->create();

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload([
            'grading_scheme_id' => $scheme->id,
            'weight_profile_id' => $otherProfile->id,
        ]))
        ->assertSessionHasErrors('weight_profile_id');
});

it('rejects a weight profile that does not match the default scheme when no scheme is chosen', function () {
    GradingScheme::factory()->asDefault()->create();
    $foreignProfile = WeightProfile::factory()->create();

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload([
            'grading_scheme_id' => null,
            'weight_profile_id' => $foreignProfile->id,
        ]))
        ->assertSessionHasErrors('weight_profile_id');
});

it('allows a weight profile matching the default scheme when no scheme is chosen', function () {
    $default = GradingScheme::factory()->asDefault()->create();
    $profile = WeightProfile::factory()->create(['grading_scheme_id' => $default->id]);

    $this->actingAs(offeringAdmin())
        ->post(route('admin.class-offerings.store'), offeringPayload([
            'grading_scheme_id' => null,
            'weight_profile_id' => $profile->id,
        ]))
        ->assertRedirect(route('admin.class-offerings.index'));
});

it('allows a weight profile with no scheme chosen and no default scheme configured', function () {
    // ASSUMPTION (see docs/open-questions.md): with no effective scheme
    // resolvable there is nothing to match the profile against yet.
    $profile = WeightProfile::factory()->create();

    $this->actingAs(offeringAdmin())
        ->post(route('admin.class-offerings.store'), offeringPayload([
            'grading_scheme_id' => null,
            'weight_profile_id' => $profile->id,
        ]))
        ->assertRedirect(route('admin.class-offerings.index'));
});

it('rejects a nonexistent grading scheme or weight profile on an offering', function () {
    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['grading_scheme_id' => 999999]))
        ->assertSessionHasErrors('grading_scheme_id');

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.create'))
        ->post(route('admin.class-offerings.store'), offeringPayload(['weight_profile_id' => 999999]))
        ->assertSessionHasErrors('weight_profile_id');
});

it('updates an offering grading links, including clearing them', function () {
    $offering = ClassOffering::factory()->create();
    $scheme = GradingScheme::factory()->create();
    $profile = WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id]);

    $payload = [
        'semester_id' => $offering->semester_id,
        'section_id' => $offering->section_id,
        'subject_id' => $offering->subject_id,
        'teacher_id' => $offering->teacher_id,
        'room' => $offering->room,
        'grading_scheme_id' => $scheme->id,
        'weight_profile_id' => $profile->id,
    ];

    $this->actingAs(offeringAdmin())
        ->patch(route('admin.class-offerings.update', $offering), $payload)
        ->assertRedirect(route('admin.class-offerings.index'));

    expect($offering->fresh()->grading_scheme_id)->toBe($scheme->id)
        ->and($offering->fresh()->weight_profile_id)->toBe($profile->id);

    $payload['grading_scheme_id'] = null;
    $payload['weight_profile_id'] = null;

    $this->actingAs(offeringAdmin())
        ->patch(route('admin.class-offerings.update', $offering), $payload)
        ->assertRedirect(route('admin.class-offerings.index'));

    expect($offering->fresh()->grading_scheme_id)->toBeNull()
        ->and($offering->fresh()->weight_profile_id)->toBeNull();
});

it('rejects an offering update whose weight profile does not match the chosen scheme', function () {
    $offering = ClassOffering::factory()->create();
    $scheme = GradingScheme::factory()->create();
    $foreignProfile = WeightProfile::factory()->create();

    $this->actingAs(offeringAdmin())
        ->from(route('admin.class-offerings.edit', $offering))
        ->patch(route('admin.class-offerings.update', $offering), [
            'semester_id' => $offering->semester_id,
            'section_id' => $offering->section_id,
            'subject_id' => $offering->subject_id,
            'grading_scheme_id' => $scheme->id,
            'weight_profile_id' => $foreignProfile->id,
        ])
        ->assertSessionHasErrors('weight_profile_id');
});
