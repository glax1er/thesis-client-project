<?php

use App\Enums\UserRole;
use App\Models\GradingPeriod;
use App\Models\GradingScheme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function periodAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function periodPayload(array $overrides = []): array
{
    if (! isset($overrides['grading_scheme_id'])) {
        $overrides['grading_scheme_id'] = GradingScheme::factory()->create()->id;
    }

    return array_merge([
        'name' => 'Quarter 1',
        'sequence' => 1,
    ], $overrides);
}

it('sends guests to login for grading periods', function () {
    $this->get(route('admin.grading-periods.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every grading period action', function (UserRole $role) {
    $period = GradingPeriod::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.grading-periods.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grading-periods.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.grading-periods.store'), periodPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grading-periods.edit', $period))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.grading-periods.update', $period), periodPayload())->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists grading periods with scheme, parent and depth, 15 per page', function () {
    $admin = periodAdmin();
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    $semester = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Omega Semester',
        'sequence' => 1,
    ]);
    GradingPeriod::factory()->childOf($semester)->create(['name' => 'Omega Prelim', 'sequence' => 1]);
    GradingPeriod::factory()->count(13)->create();

    $this->actingAs($admin)
        ->get(route('admin.grading-periods.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grading-periods/index')
            ->has('gradingPeriods.data', 15)
            ->where('gradingPeriods.per_page', 15)
            ->where('gradingPeriods.total', 15)
            ->where('gradingPeriods.last_page', 1)
            ->where('filters.search', null)
        );

    // Isolate the known rows and check their display fields. Searching
    // "Omega" matches the parent by name and the child by name (and the
    // child again by parent name) — exactly these two rows, parent first
    // (same scheme and sequence, lower id).
    $this->actingAs($admin)
        ->get(route('admin.grading-periods.index', ['search' => 'Omega']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradingPeriods.data', 2)
            ->where('gradingPeriods.data.0.name', 'Omega Semester')
            ->where('gradingPeriods.data.0.parent_name', null)
            ->where('gradingPeriods.data.0.depth', 0)
            ->where('gradingPeriods.data.1.name', 'Omega Prelim')
            ->where('gradingPeriods.data.1.parent_name', 'Omega Semester')
            ->where('gradingPeriods.data.1.scheme_name', 'K-12 Quarterly')
            ->where('gradingPeriods.data.1.depth', 1)
        );
});

it('searches grading periods by name, parent name or scheme name', function () {
    $admin = periodAdmin();
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    $parent = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 1',
    ]);
    GradingPeriod::factory()->childOf($parent)->create(['name' => 'Prelim']);
    GradingPeriod::factory()->create(['name' => 'Summer Term']);

    $this->actingAs($admin)
        ->get(route('admin.grading-periods.index', ['search' => 'K-12 Quarterly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradingPeriods.data', 2)
            ->where('filters.search', 'K-12 Quarterly')
        );

    $this->actingAs($admin)
        ->get(route('admin.grading-periods.index', ['search' => 'Summer']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('gradingPeriods.data', 1)
            ->where('gradingPeriods.data.0.name', 'Summer Term')
        );
});

it('shows the grading period create page with scheme and period options', function () {
    $this->actingAs(periodAdmin())
        ->get(route('admin.grading-periods.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grading-periods/create')
            ->has('schemes')
            ->has('periods')
        );
});

it('creates a top-level grading period without a parent or final weight', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(periodAdmin())
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'name' => 'Quarter 1',
            'sequence' => 1,
        ]))
        ->assertRedirect(route('admin.grading-periods.index'));

    $period = GradingPeriod::firstOrFail();
    expect($period->parent_id)->toBeNull()
        ->and($period->final_weight)->toBeNull();
});

it('creates a child grading period under a parent in the same scheme', function () {
    $scheme = GradingScheme::factory()->create();
    $parent = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 1',
        'sequence' => 1,
    ]);

    $this->actingAs(periodAdmin())
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'parent_id' => $parent->id,
            'name' => 'Prelim',
            'sequence' => 1,
            'final_weight' => '30.00',
        ]))
        ->assertRedirect(route('admin.grading-periods.index'));

    $child = GradingPeriod::where('name', 'Prelim')->firstOrFail();
    expect($child->parent_id)->toBe($parent->id)
        ->and($child->final_weight)->toBe('30.00');
});

it('rejects a parent period from a different grading scheme', function () {
    $otherScheme = GradingScheme::factory()->create();
    $parent = GradingPeriod::factory()->create(['grading_scheme_id' => $otherScheme->id]);
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.create'))
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'parent_id' => $parent->id,
        ]))
        ->assertSessionHasErrors('parent_id');
});

it('rejects a nonexistent scheme, parent, or out-of-range final weight', function () {
    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.create'))
        ->post(route('admin.grading-periods.store'), periodPayload(['grading_scheme_id' => 999999]))
        ->assertSessionHasErrors('grading_scheme_id');

    $scheme = GradingScheme::factory()->create();

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.create'))
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'parent_id' => 999999,
        ]))
        ->assertSessionHasErrors('parent_id');

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.create'))
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'final_weight' => '100.01',
        ]))
        ->assertSessionHasErrors('final_weight');

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.create'))
        ->post(route('admin.grading-periods.store'), periodPayload([
            'grading_scheme_id' => $scheme->id,
            'final_weight' => '-1',
        ]))
        ->assertSessionHasErrors('final_weight');
});

it('shows the grading period edit page excluding the period and its descendants as parent options', function () {
    $scheme = GradingScheme::factory()->create();
    $period = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 1',
    ]);
    $child = GradingPeriod::factory()->childOf($period)->create(['name' => 'Prelim']);

    $this->actingAs(periodAdmin())
        ->get(route('admin.grading-periods.edit', $period))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grading-periods/edit')
            ->where('gradingPeriod.id', $period->id)
            ->where('gradingPeriod.name', 'Semester 1')
            ->has('schemes')
            ->has('periods')
            ->where('excludedPeriodIds', [$period->id, $child->id])
            ->missing('gradingPeriods')
        );
});

it('updates a grading period, including moving it under a new parent and clearing the parent', function () {
    $scheme = GradingScheme::factory()->create();
    $oldParent = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 1',
    ]);
    $newParent = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 2',
    ]);
    $period = GradingPeriod::factory()->childOf($oldParent)->create([
        'name' => 'Prelim',
        'final_weight' => '30.00',
    ]);

    $this->actingAs(periodAdmin())
        ->patch(route('admin.grading-periods.update', $period), [
            'grading_scheme_id' => $scheme->id,
            'parent_id' => $newParent->id,
            'name' => 'Midterm',
            'sequence' => 2,
            'final_weight' => '40.00',
        ])
        ->assertRedirect(route('admin.grading-periods.index'));

    expect($period->fresh()->name)->toBe('Midterm')
        ->and($period->fresh()->parent_id)->toBe($newParent->id)
        ->and($period->fresh()->sequence)->toBe(2)
        ->and($period->fresh()->final_weight)->toBe('40.00');

    $this->actingAs(periodAdmin())
        ->patch(route('admin.grading-periods.update', $period), [
            'grading_scheme_id' => $scheme->id,
            'parent_id' => null,
            'name' => 'Midterm',
            'sequence' => 2,
            'final_weight' => null,
        ])
        ->assertRedirect(route('admin.grading-periods.index'));

    expect($period->fresh()->parent_id)->toBeNull()
        ->and($period->fresh()->final_weight)->toBeNull();
});

it('rejects making a period its own parent', function () {
    $period = GradingPeriod::factory()->create();

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.edit', $period))
        ->patch(route('admin.grading-periods.update', $period), [
            'grading_scheme_id' => $period->grading_scheme_id,
            'parent_id' => $period->id,
            'name' => $period->name,
            'sequence' => $period->sequence,
        ])
        ->assertSessionHasErrors('parent_id');
});

it('rejects making a descendant the parent of its ancestor (cycle)', function () {
    $scheme = GradingScheme::factory()->create();
    $period = GradingPeriod::factory()->create([
        'grading_scheme_id' => $scheme->id,
        'name' => 'Semester 1',
    ]);
    $child = GradingPeriod::factory()->childOf($period)->create(['name' => 'Prelim']);
    $grandchild = GradingPeriod::factory()->childOf($child)->create(['name' => 'Week 1-6']);

    $this->actingAs(periodAdmin())
        ->from(route('admin.grading-periods.edit', $period))
        ->patch(route('admin.grading-periods.update', $period), [
            'grading_scheme_id' => $scheme->id,
            'parent_id' => $grandchild->id,
            'name' => $period->name,
            'sequence' => $period->sequence,
        ])
        ->assertSessionHasErrors('parent_id');
});
