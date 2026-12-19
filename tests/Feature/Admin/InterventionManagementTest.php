<?php

use App\Enums\UserRole;
use App\Models\GradingScheme;
use App\Models\InterventionType;
use App\Models\StatusRule;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function interventionAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

it('sends guests to login for the interventions screens', function () {
    $scheme = GradingScheme::factory()->create();

    $this->get(route('admin.interventions'))->assertRedirect('/login');
    $this->get(route('admin.interventions.edit', $scheme))->assertRedirect('/login');
});

it('keeps non-admins out of the interventions screens', function (UserRole $role) {
    $scheme = GradingScheme::factory()->create();
    $type = InterventionType::create(['name' => 'Remedial Classes']);
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.interventions'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.interventions.edit', $scheme))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.interventions.update', $scheme), [])->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.interventions.store'), ['name' => 'X'])->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.interventions.types.update', $type), ['name' => 'Y'])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('redirects the interventions landing to the default scheme', function () {
    $default = GradingScheme::factory()->asDefault()->create();

    $this->actingAs(interventionAdmin())
        ->get(route('admin.interventions'))
        ->assertRedirect(route('admin.interventions.edit', $default));
});

it('shows intervention types with active flags and per-color suggestions', function () {
    $scheme = GradingScheme::factory()->create();
    $active = InterventionType::create(['name' => 'Remedial Classes', 'is_active' => true]);
    InterventionType::create(['name' => 'Retired Type', 'is_active' => false]);
    $green = StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00']);
    $green->interventionTypes()->attach($active->id);

    $this->actingAs(interventionAdmin())
        ->get(route('admin.interventions.edit', $scheme))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/interventions/edit')
            ->where('scheme.id', $scheme->id)
            ->has('types', 2)
            ->where('types.0.name', 'Remedial Classes')
            ->where('types.0.is_active', true)
            ->where('types.1.is_active', false)
            ->has('statusRules', 1)
            ->where('statusRules.0.color', 'Green')
            ->where('statusRules.0.suggestion_ids.0', $active->id)
            ->has('activeTypes', 1)
            ->has('schemes', 1)
        );
});

it('syncs per-color suggestions, clearing a color when nothing is checked', function () {
    $scheme = GradingScheme::factory()->create();
    $consultation = InterventionType::create(['name' => 'One-on-One Consultation']);
    $remedial = InterventionType::create(['name' => 'Remedial Classes']);
    $red = StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00']);
    $green = StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00']);
    $red->interventionTypes()->attach($remedial->id);

    $this->actingAs(interventionAdmin())
        ->patch(route('admin.interventions.update', $scheme), [
            'suggestions' => [
                $red->id => [$consultation->id, $remedial->id],
                // Green omitted entirely: nothing checked, suggestions cleared.
            ],
        ])
        ->assertRedirect(route('admin.interventions.edit', $scheme));

    expect($red->fresh()->interventionTypes()->count())->toBe(2)
        ->and($green->fresh()->interventionTypes()->count())->toBe(0);
});

it('rejects suggestions pointing at another scheme or a nonexistent type', function () {
    $scheme = GradingScheme::factory()->create();
    $foreignRule = StatusRule::create([
        'grading_scheme_id' => GradingScheme::factory()->create()->id,
        'color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00',
    ]);
    $type = InterventionType::create(['name' => 'Remedial Classes']);
    $ownRule = StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00']);

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->patch(route('admin.interventions.update', $scheme), [
            'suggestions' => [$foreignRule->id => [$type->id]],
        ])
        ->assertSessionHasErrors('suggestions');

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->patch(route('admin.interventions.update', $scheme), [
            'suggestions' => [$ownRule->id => [999999]],
        ])
        ->assertSessionHasErrors("suggestions.{$ownRule->id}.0");
});

it('creates, renames and deactivates intervention types', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->post(route('admin.interventions.store'), [
            'name' => 'Remedial Classes',
            'description' => 'After-class sessions',
        ])
        ->assertRedirect(route('admin.interventions.edit', $scheme));

    $type = InterventionType::firstOrFail();
    expect($type->description)->toBe('After-class sessions')
        ->and($type->is_active)->toBeTrue();

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->patch(route('admin.interventions.types.update', $type), [
            'name' => 'Remedial Classes',
            'description' => 'Updated',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.interventions.edit', $scheme));

    expect($type->fresh()->description)->toBe('Updated')
        ->and($type->fresh()->is_active)->toBeFalse();
});

it('rejects duplicate intervention type names', function () {
    $scheme = GradingScheme::factory()->create();
    $existing = InterventionType::create(['name' => 'Remedial Classes']);
    $other = InterventionType::create(['name' => 'Consultation']);

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->post(route('admin.interventions.store'), ['name' => 'Remedial Classes'])
        ->assertSessionHasErrors('name');

    $this->actingAs(interventionAdmin())
        ->from(route('admin.interventions.edit', $scheme))
        ->patch(route('admin.interventions.types.update', $other), ['name' => 'Remedial Classes'])
        ->assertSessionHasErrors('name');

    expect($existing->fresh()->name)->toBe('Remedial Classes');
});
