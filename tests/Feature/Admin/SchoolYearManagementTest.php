<?php

use App\Enums\UserRole;
use App\Models\SchoolYear;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function schoolYearAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function schoolYearPayload(array $overrides = []): array
{
    return array_merge([
        'name' => '2026-2027',
        'is_current' => true,
    ], $overrides);
}

it('sends guests to login for school years', function () {
    $this->get(route('admin.school-years.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every school year action', function (UserRole $role) {
    $schoolYear = SchoolYear::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.school-years.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.school-years.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.school-years.store'), schoolYearPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.school-years.edit', $schoolYear))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.school-years.update', $schoolYear), ['name' => 'X'])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists school years for the admin, 15 per page', function () {
    $admin = schoolYearAdmin();
    SchoolYear::factory()->create(['name' => '2025-2026', 'is_current' => true]);
    SchoolYear::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.school-years.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/school-years/index')
            ->has('schoolYears.data', 15)
            ->where('schoolYears.per_page', 15)
            ->where('schoolYears.total', 16)
            ->where('schoolYears.last_page', 2)
            ->where('filters.search', null)
        );
});

it('searches school years by name', function () {
    $admin = schoolYearAdmin();
    SchoolYear::factory()->create(['name' => '2025-2026']);
    SchoolYear::factory()->create(['name' => '2026-2027']);

    $this->actingAs($admin)
        ->get(route('admin.school-years.index', ['search' => '2026-2027']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schoolYears.data', 1)
            ->where('schoolYears.data.0.name', '2026-2027')
            ->where('filters.search', '2026-2027')
        );
});

it('shows the school year create page (create is not captured by school year routes)', function () {
    $this->actingAs(schoolYearAdmin())
        ->get(route('admin.school-years.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/school-years/create'));
});

it('creates a school year and makes it the only current one when marked current', function () {
    SchoolYear::factory()->create(['name' => '2025-2026', 'is_current' => true]);

    $this->actingAs(schoolYearAdmin())
        ->post(route('admin.school-years.store'), schoolYearPayload())
        ->assertRedirect(route('admin.school-years.index'));

    expect(SchoolYear::where('name', '2026-2027')->first()?->is_current)->toBeTrue()
        ->and(SchoolYear::where('name', '2025-2026')->first()?->is_current)->toBeFalse()
        ->and(SchoolYear::where('is_current', true)->count())->toBe(1);
});

it('creates a non-current school year without touching the current one', function () {
    SchoolYear::factory()->create(['name' => '2025-2026', 'is_current' => true]);

    $this->actingAs(schoolYearAdmin())
        ->post(route('admin.school-years.store'), schoolYearPayload(['is_current' => false]))
        ->assertRedirect(route('admin.school-years.index'));

    expect(SchoolYear::where('name', '2026-2027')->first()?->is_current)->toBeFalse()
        ->and(SchoolYear::where('name', '2025-2026')->first()?->is_current)->toBeTrue();
});

it('rejects a duplicate school year name on create', function () {
    SchoolYear::factory()->create(['name' => '2026-2027']);

    $this->actingAs(schoolYearAdmin())
        ->from(route('admin.school-years.create'))
        ->post(route('admin.school-years.store'), schoolYearPayload())
        ->assertSessionHasErrors('name')
        ->assertRedirect(route('admin.school-years.create'));
});

it('shows the school year edit page with only the fields it needs', function () {
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027']);

    $this->actingAs(schoolYearAdmin())
        ->get(route('admin.school-years.edit', $schoolYear))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/school-years/edit')
            ->where('schoolYear.id', $schoolYear->id)
            ->where('schoolYear.name', '2026-2027')
            ->missing('schoolYears')
        );
});

it('updates a school year and moves the current flag to it', function () {
    $current = SchoolYear::factory()->create(['name' => '2025-2026', 'is_current' => true]);
    $schoolYear = SchoolYear::factory()->create(['name' => '2026-2027', 'is_current' => false]);

    $this->actingAs(schoolYearAdmin())
        ->patch(route('admin.school-years.update', $schoolYear), [
            'name' => '2027-2028',
            'is_current' => true,
        ])
        ->assertRedirect(route('admin.school-years.index'));

    expect($schoolYear->fresh()->name)->toBe('2027-2028')
        ->and($schoolYear->fresh()->is_current)->toBeTrue()
        ->and($current->fresh()->is_current)->toBeFalse();
});

it('rejects a school year name already used by another school year on update', function () {
    SchoolYear::factory()->create(['name' => '2027-2028']);
    $schoolYear = SchoolYear::factory()->create();

    $this->actingAs(schoolYearAdmin())
        ->from(route('admin.school-years.edit', $schoolYear))
        ->patch(route('admin.school-years.update', $schoolYear), ['name' => '2027-2028'])
        ->assertSessionHasErrors('name');
});
