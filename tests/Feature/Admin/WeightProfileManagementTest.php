<?php

use App\Enums\UserRole;
use App\Models\GradeComponent;
use App\Models\GradingScheme;
use App\Models\User;
use App\Models\WeightProfile;
use Inertia\Testing\AssertableInertia as Assert;

function profileAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

/**
 * A scheme with two components (WR, OR) and a valid profile payload
 * weighting them 40/60.
 *
 * @return array{0: GradingScheme, 1: GradeComponent, 2: GradeComponent, 3: array<string, mixed>}
 */
function profileSetup(): array
{
    $scheme = GradingScheme::factory()->create(['name' => 'K-12 Quarterly']);
    $written = GradeComponent::factory()->create([
        'grading_scheme_id' => $scheme->id, 'code' => 'WR', 'name' => 'Written Work', 'sequence' => 1,
    ]);
    $oral = GradeComponent::factory()->create([
        'grading_scheme_id' => $scheme->id, 'code' => 'OR', 'name' => 'Oral Recitation', 'sequence' => 2,
    ]);

    return [$scheme, $written, $oral, [
        'grading_scheme_id' => $scheme->id,
        'name' => 'Standard',
        'items' => [
            ['grade_component_id' => $written->id, 'weight' => '40'],
            ['grade_component_id' => $oral->id, 'weight' => '60'],
        ],
    ]];
}

function profileWeight(WeightProfile $profile, int $componentId): string
{
    $component = $profile->components()->where('grade_components.id', $componentId)->firstOrFail();

    return (string) $component->pivot->weight;
}

it('sends guests to login for weight profiles', function () {
    $this->get(route('admin.weight-profiles.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every weight profile action', function (UserRole $role) {
    [, , , $payload] = profileSetup();
    $profile = WeightProfile::factory()->withItems()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.weight-profiles.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.weight-profiles.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.weight-profiles.store'), $payload)->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.weight-profiles.edit', $profile))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.weight-profiles.update', $profile), $payload)->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists weight profiles with scheme and item count, 15 per page', function () {
    $admin = profileAdmin();
    [, $written, $oral] = profileSetup();
    WeightProfile::factory()->create([
        'grading_scheme_id' => GradingScheme::where('name', 'K-12 Quarterly')->firstOrFail()->id,
        'name' => 'Standard',
    ])->components()->attach($written->id, ['weight' => '40.00']);
    WeightProfile::where('name', 'Standard')->firstOrFail()
        ->components()->attach($oral->id, ['weight' => '60.00']);
    WeightProfile::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.weight-profiles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/weight-profiles/index')
            ->has('weightProfiles.data', 15)
            ->where('weightProfiles.per_page', 15)
            ->where('weightProfiles.total', 16)
            ->where('weightProfiles.last_page', 2)
            ->where('filters.search', null)
        );

    $this->actingAs($admin)
        ->get(route('admin.weight-profiles.index', ['search' => 'Standard']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('weightProfiles.data', 1)
            ->where('weightProfiles.data.0.scheme_name', 'K-12 Quarterly')
            ->where('weightProfiles.data.0.items_count', 2)
        );
});

it('searches weight profiles by name or scheme name', function () {
    $admin = profileAdmin();
    [$scheme] = profileSetup();
    WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id, 'name' => 'Standard']);

    $this->actingAs($admin)
        ->get(route('admin.weight-profiles.index', ['search' => 'K-12 Quarterly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('weightProfiles.data', 1)
            ->where('weightProfiles.data.0.name', 'Standard')
            ->where('filters.search', 'K-12 Quarterly')
        );
});

it('shows the weight profile create page with scheme and component options', function () {
    profileSetup();

    $this->actingAs(profileAdmin())
        ->get(route('admin.weight-profiles.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/weight-profiles/create')
            ->has('schemes')
            ->has('components', 2)
            ->where('components.0.code', 'WR')
            ->where('components.0.grading_scheme_id', GradingScheme::firstOrFail()->id)
        );
});

it('creates a weight profile with items totaling 100', function () {
    [, $written, $oral, $payload] = profileSetup();

    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertRedirect(route('admin.weight-profiles.index'));

    $profile = WeightProfile::firstOrFail();
    expect($profile->components)->toHaveCount(2)
        ->and(bccomp(profileWeight($profile, $written->id), '40', 2))->toBe(0)
        ->and(bccomp(profileWeight($profile, $oral->id), '60', 2))->toBe(0);
});

it('ignores item rows left blank in the form', function () {
    [$scheme, $written, $oral, $payload] = profileSetup();
    $exam = GradeComponent::factory()->create([
        'grading_scheme_id' => $scheme->id, 'code' => 'EX', 'name' => 'Examination',
    ]);
    $payload['items'][] = ['grade_component_id' => $exam->id, 'weight' => ''];

    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertRedirect(route('admin.weight-profiles.index'));

    expect(WeightProfile::firstOrFail()->components->pluck('id'))
        ->toContain($written->id, $oral->id)
        ->not->toContain($exam->id);
});

it('rejects items that do not total exactly 100', function () {
    [, , $oral, $payload] = profileSetup();
    $payload['items'][1] = ['grade_component_id' => $oral->id, 'weight' => '50'];

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('items');

    expect(WeightProfile::count())->toBe(0);
});

it('rejects a profile with no weighted items at all', function () {
    [, $written, , $payload] = profileSetup();
    $payload['items'] = [
        ['grade_component_id' => $written->id, 'weight' => ''],
    ];

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('items');
});

it('rejects an item component that belongs to a different scheme', function () {
    [$scheme, $written, , $payload] = profileSetup();
    $foreign = GradeComponent::factory()->create(); // own scheme
    $payload['items'] = [
        ['grade_component_id' => $written->id, 'weight' => '40'],
        ['grade_component_id' => $foreign->id, 'weight' => '60'],
    ];

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('items.1.grade_component_id');
});

it('rejects the same component twice in the items', function () {
    [, $written, , $payload] = profileSetup();
    $payload['items'] = [
        ['grade_component_id' => $written->id, 'weight' => '40'],
        ['grade_component_id' => $written->id, 'weight' => '60'],
    ];

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('items.1.grade_component_id');
});

it('rejects zero, negative, over-100 or more-than-2-decimal weights', function () {
    [, $written, $oral, $payload] = profileSetup();

    foreach (['0', '-5', '100.01', '33.333'] as $badWeight) {
        $payload['items'] = [
            ['grade_component_id' => $written->id, 'weight' => $badWeight],
            ['grade_component_id' => $oral->id, 'weight' => '60'],
        ];

        $this->actingAs(profileAdmin())
            ->from(route('admin.weight-profiles.create'))
            ->post(route('admin.weight-profiles.store'), $payload)
            ->assertSessionHasErrors('items.0.weight');
    }
});

it('rejects a non-numeric weight with a validation error, not a crash', function () {
    [, $written, $oral, $payload] = profileSetup();
    $payload['items'] = [
        ['grade_component_id' => $written->id, 'weight' => 'abc'],
        ['grade_component_id' => $oral->id, 'weight' => '60'],
    ];

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('items.0.weight')
        ->assertRedirect(route('admin.weight-profiles.create'));

    expect(WeightProfile::count())->toBe(0);
});

it('rejects a nonexistent component or scheme', function () {
    [, $written, , $payload] = profileSetup();

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), [
            'grading_scheme_id' => $payload['grading_scheme_id'],
            'name' => 'Standard',
            'items' => [
                ['grade_component_id' => 999999, 'weight' => '100'],
            ],
        ])
        ->assertSessionHasErrors('items.0.grade_component_id');

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), [
            'grading_scheme_id' => 999999,
            'name' => 'Standard',
            'items' => [
                ['grade_component_id' => $written->id, 'weight' => '100'],
            ],
        ])
        ->assertSessionHasErrors('grading_scheme_id');
});

it('rejects a duplicate profile name within the same scheme but allows it in another scheme', function () {
    [$scheme, , , $payload] = profileSetup();
    WeightProfile::factory()->create(['grading_scheme_id' => $scheme->id, 'name' => 'Standard']);

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.create'))
        ->post(route('admin.weight-profiles.store'), $payload)
        ->assertSessionHasErrors('name');

    $otherScheme = GradingScheme::factory()->create();
    $otherComponent = GradeComponent::factory()->create(['grading_scheme_id' => $otherScheme->id]);

    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), [
            'grading_scheme_id' => $otherScheme->id,
            'name' => 'Standard',
            'items' => [
                ['grade_component_id' => $otherComponent->id, 'weight' => '100'],
            ],
        ])
        ->assertRedirect(route('admin.weight-profiles.index'));
});

it('shows the weight profile edit page with its current items', function () {
    [, $written, $oral, $payload] = profileSetup();
    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), $payload);
    $profile = WeightProfile::firstOrFail();

    $this->actingAs(profileAdmin())
        ->get(route('admin.weight-profiles.edit', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/weight-profiles/edit')
            ->where('weightProfile.id', $profile->id)
            ->where('weightProfile.grading_scheme_id', $profile->grading_scheme_id)
            ->has('weightProfile.items', 2)
            ->has('schemes')
            ->has('components')
            ->missing('weightProfiles')
        );

    expect($profile->components->pluck('id')->all())
        ->toContain($written->id, $oral->id);
});

it('updates a weight profile, replacing its items as a complete set', function () {
    [$scheme, $written, $oral, $payload] = profileSetup();
    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), $payload);
    $profile = WeightProfile::firstOrFail();

    $this->actingAs(profileAdmin())
        ->patch(route('admin.weight-profiles.update', $profile), [
            'grading_scheme_id' => $scheme->id,
            'name' => 'Exam Heavy',
            'items' => [
                ['grade_component_id' => $written->id, 'weight' => '100'],
                ['grade_component_id' => $oral->id, 'weight' => ''],
            ],
        ])
        ->assertRedirect(route('admin.weight-profiles.index'));

    $profile->refresh();
    expect($profile->name)->toBe('Exam Heavy')
        ->and($profile->components)->toHaveCount(1)
        ->and(bccomp(profileWeight($profile, $written->id), '100', 2))->toBe(0);
});

it('rejects an update whose items do not total 100 and leaves the stored items untouched', function () {
    [, $written, $oral, $payload] = profileSetup();
    $this->actingAs(profileAdmin())
        ->post(route('admin.weight-profiles.store'), $payload);
    $profile = WeightProfile::firstOrFail();

    $this->actingAs(profileAdmin())
        ->from(route('admin.weight-profiles.edit', $profile))
        ->patch(route('admin.weight-profiles.update', $profile), [
            'grading_scheme_id' => $profile->grading_scheme_id,
            'name' => $profile->name,
            'items' => [
                ['grade_component_id' => $written->id, 'weight' => '10'],
                ['grade_component_id' => $oral->id, 'weight' => '10'],
            ],
        ])
        ->assertSessionHasErrors('items');

    $profile->refresh();
    expect($profile->components)->toHaveCount(2)
        ->and(bccomp(profileWeight($profile, $written->id), '40', 2))->toBe(0);
});
