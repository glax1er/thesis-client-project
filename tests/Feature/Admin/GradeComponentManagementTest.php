<?php

use App\Enums\UserRole;
use App\Models\GradeComponent;
use App\Models\GradingScheme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function componentAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function componentPayload(array $overrides = []): array
{
    if (! isset($overrides['grading_scheme_id'])) {
        $overrides['grading_scheme_id'] = GradingScheme::factory()->create()->id;
    }

    return array_merge([
        'code' => 'WR',
        'name' => 'Written Work',
        'sequence' => 1,
    ], $overrides);
}

it('sends guests to login for grade components', function () {
    $this->get(route('admin.grade-components.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every grade component action', function (UserRole $role) {
    $component = GradeComponent::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.grade-components.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grade-components.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.grade-components.store'), componentPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grade-components.edit', $component))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.grade-components.update', $component), componentPayload())->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists grade components with their scheme, 15 per page', function () {
    $admin = componentAdmin();
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    GradeComponent::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'code' => 'WR',
        'name' => 'Written Work',
    ]);
    GradeComponent::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.grade-components.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grade-components/index')
            ->has('gradeComponents.data', 15)
            ->where('gradeComponents.per_page', 15)
            ->where('gradeComponents.total', 16)
            ->where('gradeComponents.last_page', 2)
            ->where('filters.search', null)
        );

    $this->actingAs($admin)
        ->get(route('admin.grade-components.index', ['search' => 'Written Work']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradeComponents.data', 1)
            ->where('gradeComponents.data.0.code', 'WR')
            ->where('gradeComponents.data.0.scheme_name', 'K-12 Quarterly')
        );
});

it('searches grade components by code, name or scheme name', function () {
    $admin = componentAdmin();
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    GradeComponent::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'code' => 'WR',
        'name' => 'Written Work',
    ]);
    GradeComponent::factory()->create(['code' => 'PT', 'name' => 'Performance Tasks']);

    $this->actingAs($admin)
        ->get(route('admin.grade-components.index', ['search' => 'Performance']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradeComponents.data', 1)
            ->where('gradeComponents.data.0.code', 'PT')
        );

    $this->actingAs($admin)
        ->get(route('admin.grade-components.index', ['search' => 'K-12 Quarterly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradeComponents.data', 1)
            ->where('gradeComponents.data.0.name', 'Written Work')
            ->where('filters.search', 'K-12 Quarterly')
        );
});

it('shows the grade component create page with scheme options', function () {
    $this->actingAs(componentAdmin())
        ->get(route('admin.grade-components.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grade-components/create')
            ->has('schemes')
        );
});

it('creates a grade component in a scheme', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(componentAdmin())
        ->post(route('admin.grade-components.store'), componentPayload(['grading_scheme_id' => $scheme->id]))
        ->assertRedirect(route('admin.grade-components.index'));

    $component = GradeComponent::firstOrFail();
    expect($component->grading_scheme_id)->toBe($scheme->id)
        ->and($component->code)->toBe('WR')
        ->and($component->name)->toBe('Written Work');
});

it('rejects a duplicate component code within the same scheme but allows it in another scheme', function () {
    $scheme = GradingScheme::factory()->create();
    GradeComponent::factory()->create(['grading_scheme_id' => $scheme->id, 'code' => 'WR']);

    $this->actingAs(componentAdmin())
        ->from(route('admin.grade-components.create'))
        ->post(route('admin.grade-components.store'), componentPayload(['grading_scheme_id' => $scheme->id]))
        ->assertSessionHasErrors('code');

    $otherScheme = GradingScheme::factory()->create();

    $this->actingAs(componentAdmin())
        ->post(route('admin.grade-components.store'), componentPayload(['grading_scheme_id' => $otherScheme->id]))
        ->assertRedirect(route('admin.grade-components.index'));
});

it('rejects a component code longer than 10 characters and a nonexistent scheme', function () {
    $this->actingAs(componentAdmin())
        ->from(route('admin.grade-components.create'))
        ->post(route('admin.grade-components.store'), componentPayload(['code' => 'ABCDEFGHIJK']))
        ->assertSessionHasErrors('code');

    $this->actingAs(componentAdmin())
        ->from(route('admin.grade-components.create'))
        ->post(route('admin.grade-components.store'), componentPayload(['grading_scheme_id' => 999999]))
        ->assertSessionHasErrors('grading_scheme_id');
});

it('shows the grade component edit page with only the fields it needs', function () {
    $component = GradeComponent::factory()->create(['code' => 'WR']);

    $this->actingAs(componentAdmin())
        ->get(route('admin.grade-components.edit', $component))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grade-components/edit')
            ->where('gradeComponent.id', $component->id)
            ->where('gradeComponent.code', 'WR')
            ->where('gradeComponent.grading_scheme_id', $component->grading_scheme_id)
            ->has('schemes')
            ->missing('gradeComponents')
        );
});

it('updates a grade component', function () {
    $component = GradeComponent::factory()->create(['code' => 'WR', 'name' => 'Written Work']);

    $this->actingAs(componentAdmin())
        ->patch(route('admin.grade-components.update', $component), componentPayload([
            'grading_scheme_id' => $component->grading_scheme_id,
            'code' => 'WW',
            'name' => 'Written Works',
            'sequence' => 2,
        ]))
        ->assertRedirect(route('admin.grade-components.index'));

    expect($component->fresh()->code)->toBe('WW')
        ->and($component->fresh()->name)->toBe('Written Works')
        ->and($component->fresh()->sequence)->toBe(2);
});

it('rejects reusing a code from another component in the same scheme on update', function () {
    $scheme = GradingScheme::factory()->create();
    GradeComponent::factory()->create(['grading_scheme_id' => $scheme->id, 'code' => 'PT']);
    $component = GradeComponent::factory()->create(['grading_scheme_id' => $scheme->id, 'code' => 'WR']);

    $this->actingAs(componentAdmin())
        ->from(route('admin.grade-components.edit', $component))
        ->patch(route('admin.grade-components.update', $component), componentPayload([
            'grading_scheme_id' => $scheme->id,
            'code' => 'PT',
        ]))
        ->assertSessionHasErrors('code');
});
