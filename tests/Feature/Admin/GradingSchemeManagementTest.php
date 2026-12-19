<?php

use App\Enums\UserRole;
use App\Models\GradingScheme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function schemeAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function schemePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'K-12 Quarterly',
        'passing_grade' => '75.00',
        'decimal_places' => 2,
    ], $overrides);
}

it('sends guests to login for grading schemes', function () {
    $this->get(route('admin.grading-schemes.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every grading scheme action', function (UserRole $role) {
    $scheme = GradingScheme::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.grading-schemes.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grading-schemes.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.grading-schemes.store'), schemePayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grading-schemes.edit', $scheme))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.grading-schemes.update', $scheme), schemePayload())->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists grading schemes for the admin, 15 per page', function () {
    $admin = schemeAdmin();
    GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    GradingScheme::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.grading-schemes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grading-schemes/index')
            ->has('gradingSchemes.data', 15)
            ->where('gradingSchemes.per_page', 15)
            ->where('gradingSchemes.total', 16)
            ->where('gradingSchemes.last_page', 2)
            ->where('filters.search', null)
        );
});

it('searches grading schemes by name', function () {
    $admin = schemeAdmin();
    GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    GradingScheme::factory()->create(['name' => 'College Semester']);

    $this->actingAs($admin)
        ->get(route('admin.grading-schemes.index', ['search' => 'Quarterly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradingSchemes.data', 1)
            ->where('gradingSchemes.data.0.name', 'K-12 Quarterly')
            ->where('filters.search', 'Quarterly')
        );
});

it('shows the grading scheme create page (create is not captured by scheme routes)', function () {
    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-schemes.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/grading-schemes/create'));
});

it('creates a grading scheme', function () {
    $this->actingAs(schemeAdmin())
        ->post(route('admin.grading-schemes.store'), schemePayload())
        ->assertRedirect(route('admin.grading-schemes.index'));

    $scheme = GradingScheme::firstOrFail();
    expect($scheme->name)->toBe('K-12 Quarterly')
        ->and($scheme->passing_grade)->toBe('75.00')
        ->and($scheme->decimal_places)->toBe(2)
        ->and($scheme->is_default)->toBeFalse();
});

it('rejects a duplicate grading scheme name', function () {
    GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);

    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.create'))
        ->post(route('admin.grading-schemes.store'), schemePayload())
        ->assertSessionHasErrors('name')
        ->assertRedirect(route('admin.grading-schemes.create'));
});

it('rejects a passing grade above 100 or below 0 and decimal places outside 0-4', function () {
    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.create'))
        ->post(route('admin.grading-schemes.store'), schemePayload(['passing_grade' => '100.01']))
        ->assertSessionHasErrors('passing_grade');

    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.create'))
        ->post(route('admin.grading-schemes.store'), schemePayload(['passing_grade' => '-1']))
        ->assertSessionHasErrors('passing_grade');

    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.create'))
        ->post(route('admin.grading-schemes.store'), schemePayload(['decimal_places' => 5]))
        ->assertSessionHasErrors('decimal_places');

    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.create'))
        ->post(route('admin.grading-schemes.store'), schemePayload(['decimal_places' => -1]))
        ->assertSessionHasErrors('decimal_places');
});

it('makes a newly created scheme the only default when marked default', function () {
    $current = GradingScheme::factory()->asDefault()->create();

    $this->actingAs(schemeAdmin())
        ->post(route('admin.grading-schemes.store'), schemePayload(['is_default' => true]))
        ->assertRedirect(route('admin.grading-schemes.index'));

    expect($current->fresh()->is_default)->toBeFalse()
        ->and(GradingScheme::where('is_default', true)->count())->toBe(1);
});

it('shows the grading scheme edit page with only the fields it needs', function () {
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);

    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-schemes.edit', $scheme))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grading-schemes/edit')
            ->where('gradingScheme.id', $scheme->id)
            ->where('gradingScheme.name', 'K-12 Quarterly')
            ->where('gradingScheme.passing_grade', '75.00')
            ->missing('gradingSchemes')
        );
});

it('updates a grading scheme', function () {
    $scheme = GradingScheme::factory()->create(['name' => 'Old Scheme']);

    $this->actingAs(schemeAdmin())
        ->patch(route('admin.grading-schemes.update', $scheme), schemePayload([
            'name' => 'College Semester',
            'passing_grade' => '60.00',
            'decimal_places' => 1,
        ]))
        ->assertRedirect(route('admin.grading-schemes.index'));

    expect($scheme->fresh()->name)->toBe('College Semester')
        ->and($scheme->fresh()->passing_grade)->toBe('60.00')
        ->and($scheme->fresh()->decimal_places)->toBe(1);
});

it('rejects a grading scheme name already used by another scheme on update', function () {
    GradingScheme::factory()->create(['name' => 'College Semester']);
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);

    $this->actingAs(schemeAdmin())
        ->from(route('admin.grading-schemes.edit', $scheme))
        ->patch(route('admin.grading-schemes.update', $scheme), schemePayload(['name' => 'College Semester']))
        ->assertSessionHasErrors('name');
});

it('keeps only one default scheme when marking another scheme default on update', function () {
    $current = GradingScheme::factory()->asDefault()->create();
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(schemeAdmin())
        ->patch(route('admin.grading-schemes.update', $scheme), schemePayload([
            'name' => $scheme->name,
            'is_default' => true,
        ]))
        ->assertRedirect(route('admin.grading-schemes.index'));

    expect($scheme->fresh()->is_default)->toBeTrue()
        ->and($current->fresh()->is_default)->toBeFalse();
});

it('sends guests to login and non-admins out of the grading-rules landing', function (UserRole $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('admin.grading-rules'))
        ->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('sends guests to login for the grading-rules landing', function () {
    $this->get(route('admin.grading-rules'))->assertRedirect('/login');
});

it('redirects the grading-rules landing to scheme creation when no scheme exists', function () {
    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-rules'))
        ->assertRedirect(route('admin.grading-schemes.create'));
});

it('redirects the grading-rules landing to the only scheme when there is one', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-rules'))
        ->assertRedirect(route('admin.grading-schemes.edit', $scheme));
});

it('redirects the grading-rules landing to the default scheme when several exist', function () {
    GradingScheme::factory()->create(['name' => 'AAA First Alphabetically']);
    $default = GradingScheme::factory()->asDefault()->create(['name' => 'ZZZ Default']);

    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-rules'))
        ->assertRedirect(route('admin.grading-schemes.edit', $default));
});

it('includes every scheme as options on the scheme edit page for the selector', function () {
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    GradingScheme::factory()->create(['name' => 'College Semester']);

    $this->actingAs(schemeAdmin())
        ->get(route('admin.grading-schemes.edit', $scheme))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schemes', 2)
            ->where('schemes.0.name', 'College Semester')
            ->where('schemes.1.name', 'K-12 Quarterly')
        );
});

it('allows unmarking the only default scheme', function () {
    $scheme = GradingScheme::factory()->asDefault()->create(['name' => 'K-12 Quarterly']);

    $this->actingAs(schemeAdmin())
        ->patch(route('admin.grading-schemes.update', $scheme), schemePayload(['is_default' => false]))
        ->assertRedirect(route('admin.grading-schemes.index'));

    expect($scheme->fresh()->is_default)->toBeFalse();
});
