<?php

use App\Enums\UserRole;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function sectionAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function sectionPayload(array $overrides = []): array
{
    return array_merge([
        'code' => 'STEM 11A',
        'year_level' => 'Grade 11',
        'strand' => null,
        'adviser_id' => null,
    ], $overrides);
}

it('sends guests to login for sections', function () {
    $this->get(route('admin.sections.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every section action', function (UserRole $role) {
    $section = Section::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.sections.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.sections.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.sections.store'), sectionPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.sections.edit', $section))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.sections.update', $section), [
        'code' => 'X-1', 'year_level' => 'Grade 1',
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists sections with their adviser, 15 per page', function () {
    $admin = sectionAdmin();
    $adviser = Teacher::factory()->create(['full_name' => 'Ana Santos']);
    Section::factory()->create(['code' => 'RIZAL-7', 'adviser_id' => $adviser->id]);
    Section::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.sections.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sections/index')
            ->has('sections.data', 15)
            ->where('sections.per_page', 15)
            ->where('sections.total', 16)
            ->where('sections.last_page', 2)
        );
});

it('searches sections by code, year level or adviser name', function () {
    $admin = sectionAdmin();
    $adviser = Teacher::factory()->create(['full_name' => 'Ana Santos']);
    Section::factory()->create(['code' => 'RIZAL-7', 'year_level' => 'Grade 7', 'adviser_id' => $adviser->id]);
    Section::factory()->create(['code' => 'MABINI-8', 'year_level' => 'Grade 8', 'adviser_id' => null]);

    $this->actingAs($admin)
        ->get(route('admin.sections.index', ['search' => 'MABINI']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections.data', 1)
            ->where('sections.data.0.code', 'MABINI-8')
        );

    $this->actingAs($admin)
        ->get(route('admin.sections.index', ['search' => 'Grade 7']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections.data', 1)
            ->where('sections.data.0.code', 'RIZAL-7')
        );

    $this->actingAs($admin)
        ->get(route('admin.sections.index', ['search' => 'Santos']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections.data', 1)
            ->where('sections.data.0.adviser.full_name', 'Ana Santos')
            ->where('filters.search', 'Santos')
        );
});

it('shows the section create page with teacher options', function () {
    Teacher::factory()->create(['full_name' => 'Ana Santos']);

    $this->actingAs(sectionAdmin())
        ->get(route('admin.sections.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sections/create')
            ->has('teachers', 1)
            ->where('teachers.0.full_name', 'Ana Santos')
        );
});

it('creates a section with and without an adviser', function () {
    $adviser = Teacher::factory()->create();

    $this->actingAs(sectionAdmin())
        ->post(route('admin.sections.store'), sectionPayload(['adviser_id' => $adviser->id]))
        ->assertRedirect(route('admin.sections.index'));

    $this->actingAs(sectionAdmin())
        ->post(route('admin.sections.store'), sectionPayload(['code' => 'HUMSS 12B', 'year_level' => 'Grade 12']))
        ->assertRedirect(route('admin.sections.index'));

    expect(Section::where('code', 'STEM 11A')->first()?->adviser_id)->toBe($adviser->id)
        ->and(Section::where('code', 'HUMSS 12B')->first()?->adviser_id)->toBeNull();
});

it('rejects a duplicate section code on create', function () {
    Section::factory()->create(['code' => 'STEM 11A']);

    $this->actingAs(sectionAdmin())
        ->from(route('admin.sections.create'))
        ->post(route('admin.sections.store'), sectionPayload())
        ->assertSessionHasErrors('code')
        ->assertRedirect(route('admin.sections.create'));
});

it('rejects an adviser that is not an existing teacher', function () {
    $this->actingAs(sectionAdmin())
        ->from(route('admin.sections.create'))
        ->post(route('admin.sections.store'), sectionPayload(['adviser_id' => 999999]))
        ->assertSessionHasErrors('adviser_id');
});

it('shows the section edit page with the section and teacher options', function () {
    $section = Section::factory()->create();

    $this->actingAs(sectionAdmin())
        ->get(route('admin.sections.edit', $section))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sections/edit')
            ->where('section.id', $section->id)
            ->where('section.code', $section->code)
            ->has('teachers', 1)
            ->missing('sections')
        );
});

it('updates a section, including changing and clearing the adviser', function () {
    $section = Section::factory()->create(['code' => 'STEM 11A']);
    $adviser = Teacher::factory()->create();

    $this->actingAs(sectionAdmin())
        ->patch(route('admin.sections.update', $section), [
            'code' => 'STEM 11B',
            'year_level' => 'Grade 12',
            'adviser_id' => $adviser->id,
        ])
        ->assertRedirect(route('admin.sections.index'));

    expect($section->fresh()->code)->toBe('STEM 11B')
        ->and($section->fresh()->year_level)->toBe('Grade 12')
        ->and($section->fresh()->adviser_id)->toBe($adviser->id);

    $this->actingAs(sectionAdmin())
        ->patch(route('admin.sections.update', $section), [
            'code' => 'STEM 11B',
            'year_level' => 'Grade 12',
            'adviser_id' => null,
        ])
        ->assertRedirect(route('admin.sections.index'));

    expect($section->fresh()->adviser_id)->toBeNull();
});

it('rejects a section code already used by another section on update', function () {
    Section::factory()->create(['code' => 'HUMSS 12B']);
    $section = Section::factory()->create(['code' => 'STEM 11A']);

    $this->actingAs(sectionAdmin())
        ->from(route('admin.sections.edit', $section))
        ->patch(route('admin.sections.update', $section), [
            'code' => 'HUMSS 12B', 'year_level' => 'Grade 11',
        ])
        ->assertSessionHasErrors('code');
});

it('rejects year levels other than Grade 11 and Grade 12 on create', function () {
    foreach (['Grade 7', 'Kindergarten', ''] as $badLevel) {
        $this->actingAs(sectionAdmin())
            ->from(route('admin.sections.create'))
            ->post(route('admin.sections.store'), sectionPayload(['year_level' => $badLevel === '' ? null : $badLevel]))
            ->assertSessionHasErrors('year_level');
    }

    foreach (['Grade 11', 'Grade 12'] as $level) {
        $this->actingAs(sectionAdmin())
            ->post(route('admin.sections.store'), sectionPayload([
                'code' => 'SEC-'.$level,
                'year_level' => $level,
            ]))
            ->assertRedirect(route('admin.sections.index'));
    }
});

it('lets a section with a legacy year level stay unchanged on edit, but rejects switching to another non-SHS level', function () {
    // Legacy row written before the Grade 11/12 constraint (Step B).
    $section = Section::factory()->create(['code' => 'OLD-7', 'year_level' => 'Grade 7']);

    $this->actingAs(sectionAdmin())
        ->patch(route('admin.sections.update', $section), [
            'code' => 'OLD-7', 'year_level' => 'Grade 7', 'adviser_id' => null,
        ])
        ->assertRedirect(route('admin.sections.index'));

    $this->actingAs(sectionAdmin())
        ->from(route('admin.sections.edit', $section))
        ->patch(route('admin.sections.update', $section), [
            'code' => 'OLD-7', 'year_level' => 'Grade 9', 'adviser_id' => null,
        ])
        ->assertSessionHasErrors('year_level');

    $this->actingAs(sectionAdmin())
        ->patch(route('admin.sections.update', $section), [
            'code' => 'OLD-7', 'year_level' => 'Grade 12', 'adviser_id' => null,
        ])
        ->assertRedirect(route('admin.sections.index'));

    expect($section->fresh()->year_level)->toBe('Grade 12');
});

it('stores, clears and searches a section strand', function () {
    $admin = sectionAdmin();

    $this->actingAs($admin)
        ->post(route('admin.sections.store'), sectionPayload(['strand' => 'TVL-ICT']))
        ->assertRedirect(route('admin.sections.index'));

    $section = Section::firstOrFail();
    expect($section->strand)->toBe('TVL-ICT');

    $this->actingAs($admin)
        ->get(route('admin.sections.index', ['search' => 'TVL-ICT']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections.data', 1)
            ->where('sections.data.0.strand', 'TVL-ICT')
        );

    $this->actingAs($admin)
        ->patch(route('admin.sections.update', $section), [
            'code' => $section->code,
            'year_level' => $section->year_level,
            'strand' => '',
            'adviser_id' => null,
        ])
        ->assertRedirect(route('admin.sections.index'));

    expect($section->fresh()->strand)->toBeNull();
});

it('shows the section strand on the edit page', function () {
    $section = Section::factory()->create(['strand' => 'ABM', 'year_level' => 'Grade 11']);

    $this->actingAs(sectionAdmin())
        ->get(route('admin.sections.edit', $section))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('section.strand', 'ABM')
            ->where('section.year_level', 'Grade 11')
        );
});
