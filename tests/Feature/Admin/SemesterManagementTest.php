<?php

use App\Enums\UserRole;
use App\Models\SchoolYear;
use App\Models\Semester;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function semesterAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function semesterPayload(array $overrides = []): array
{
    // Only create a throwaway school year when the caller did not supply
    // one — array_merge would otherwise evaluate (and insert) it anyway,
    // colliding with years the tests create explicitly.
    if (! isset($overrides['school_year_id'])) {
        $overrides['school_year_id'] = SchoolYear::factory()->create([
            'name' => fake()->unique()->numerify('####-####'),
        ])->id;
    }

    return array_merge([
        'name' => 'First Semester',
        'start_date' => '2026-08-10',
        'end_date' => '2026-12-15',
        'is_current' => true,
    ], $overrides);
}

it('sends guests to login for semesters', function () {
    $this->get(route('admin.semesters.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every semester action', function (UserRole $role) {
    $semester = Semester::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.semesters.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.semesters.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.semesters.store'), semesterPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.semesters.edit', $semester))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.semesters.update', $semester), [
        'school_year_id' => $semester->school_year_id, 'name' => 'X',
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists semesters with their school year, 15 per page', function () {
    $admin = semesterAdmin();
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester']);
    Semester::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.semesters.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/semesters/index')
            ->has('semesters.data', 15)
            ->where('semesters.per_page', 15)
            ->where('semesters.total', 16)
            ->where('semesters.last_page', 2)
        );
});

it('searches semesters by name or school year name', function () {
    $admin = semesterAdmin();
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester']);
    Semester::factory()->create(['name' => 'Summer']);

    $this->actingAs($admin)
        ->get(route('admin.semesters.index', ['search' => 'Summer']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('semesters.data', 1)
            ->where('semesters.data.0.name', 'Summer')
        );

    $this->actingAs($admin)
        ->get(route('admin.semesters.index', ['search' => '2026-2027']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('semesters.data', 1)
            ->where('semesters.data.0.name', 'First Semester')
            ->where('filters.search', '2026-2027')
        );
});

it('shows the semester create page with school year options', function () {
    SchoolYear::factory()->create(['name' => '2026-2027']);

    $this->actingAs(semesterAdmin())
        ->get(route('admin.semesters.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/semesters/create')
            ->has('school_years', 1)
            ->where('school_years.0.name', '2026-2027')
        );
});

it('creates a semester', function () {
    $payload = semesterPayload();

    $this->actingAs(semesterAdmin())
        ->post(route('admin.semesters.store'), $payload)
        ->assertRedirect(route('admin.semesters.index'));

    $semester = Semester::firstOrFail();

    expect($semester->school_year_id)->toBe($payload['school_year_id'])
        ->and($semester->name)->toBe('First Semester')
        ->and($semester->start_date->format('Y-m-d'))->toBe('2026-08-10')
        ->and($semester->end_date->format('Y-m-d'))->toBe('2026-12-15')
        ->and($semester->is_current)->toBeTrue();
});

it('rejects a duplicate semester name within the same school year but allows it in another', function () {
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    $otherYear = SchoolYear::factory()->create(['name' => '2027-2028']);
    Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester']);

    $this->actingAs(semesterAdmin())
        ->from(route('admin.semesters.create'))
        ->post(route('admin.semesters.store'), semesterPayload(['school_year_id' => $schoolYear->id]))
        ->assertSessionHasErrors('name');

    $this->actingAs(semesterAdmin())
        ->post(route('admin.semesters.store'), semesterPayload(['school_year_id' => $otherYear->id]))
        ->assertRedirect(route('admin.semesters.index'));

    expect(Semester::where('name', 'First Semester')->count())->toBe(2);
});

it('rejects an end date before the start date and a missing school year', function () {
    $this->actingAs(semesterAdmin())
        ->from(route('admin.semesters.create'))
        ->post(route('admin.semesters.store'), semesterPayload(['end_date' => '2026-01-01']))
        ->assertSessionHasErrors('end_date');

    $this->actingAs(semesterAdmin())
        ->from(route('admin.semesters.create'))
        ->post(route('admin.semesters.store'), semesterPayload(['school_year_id' => 999999]))
        ->assertSessionHasErrors('school_year_id');
});

it('makes a newly current semester the only current one in its school year, leaving other years alone', function () {
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);
    $otherYear = SchoolYear::factory()->create(['name' => '2027-2028']);
    $first = Semester::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'First Semester', 'is_current' => true]);
    $otherCurrent = Semester::factory()->create(['school_year_id' => $otherYear->id, 'name' => 'First Semester', 'is_current' => true]);

    $this->actingAs(semesterAdmin())
        ->post(route('admin.semesters.store'), semesterPayload([
            'school_year_id' => $schoolYear->id,
            'name' => 'Second Semester',
        ]))
        ->assertRedirect(route('admin.semesters.index'));

    expect($first->fresh()->is_current)->toBeFalse()
        ->and(Semester::where('name', 'Second Semester')->first()?->is_current)->toBeTrue()
        // ASSUMPTION: semester is_current is scoped per school year.
        ->and($otherCurrent->fresh()->is_current)->toBeTrue();
});

it('shows the semester edit page with the semester and school year options', function () {
    $semester = Semester::factory()->create();

    $this->actingAs(semesterAdmin())
        ->get(route('admin.semesters.edit', $semester))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/semesters/edit')
            ->where('semester.id', $semester->id)
            ->where('semester.school_year_id', $semester->school_year_id)
            ->has('school_years', 1)
            ->missing('semesters')
        );
});

it('updates a semester', function () {
    $semester = Semester::factory()->create(['name' => 'First Semester']);

    $this->actingAs(semesterAdmin())
        ->patch(route('admin.semesters.update', $semester), [
            'school_year_id' => $semester->school_year_id,
            'name' => 'Second Semester',
            'start_date' => '2027-01-05',
            'end_date' => '2027-05-20',
            'is_current' => false,
        ])
        ->assertRedirect(route('admin.semesters.index'));

    expect($semester->fresh()->name)->toBe('Second Semester')
        ->and($semester->fresh()->start_date->format('Y-m-d'))->toBe('2027-01-05');
});

it('rejects renaming a semester to a name used in the school year it moves to', function () {
    $targetYear = SchoolYear::factory()->create(['name' => '2027-2028']);
    Semester::factory()->create(['school_year_id' => $targetYear->id, 'name' => 'Second Semester']);
    $semester = Semester::factory()->create(['name' => 'Second Semester']);

    $this->actingAs(semesterAdmin())
        ->from(route('admin.semesters.edit', $semester))
        ->patch(route('admin.semesters.update', $semester), [
            'school_year_id' => $targetYear->id,
            'name' => 'Second Semester',
        ])
        ->assertSessionHasErrors('name');
});
