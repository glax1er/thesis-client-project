<?php

use App\Enums\UserRole;
use App\Models\GradingScheme;
use App\Models\StatusRule;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function statusRuleAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function statusRulePayload(array $overrides = []): array
{
    return array_merge([
        'status_rules' => [
            ['color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00'],
            ['color' => 'Yellow', 'label' => 'For Support', 'min_score' => '75.00'],
            ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
        ],
    ], $overrides);
}

it('sends guests to login for the status color screens', function () {
    $scheme = GradingScheme::factory()->create();

    $this->get(route('admin.status-colors'))->assertRedirect('/login');
    $this->get(route('admin.status-colors.edit', $scheme))->assertRedirect('/login');
});

it('keeps non-admins out of the status color screens', function (UserRole $role) {
    $scheme = GradingScheme::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.status-colors'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.status-colors.edit', $scheme))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.status-colors.update', $scheme), statusRulePayload())->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('redirects the status colors landing to the default scheme', function () {
    $this->actingAs(statusRuleAdmin())
        ->get(route('admin.status-colors'))
        ->assertRedirect(route('admin.grading-schemes.create'));

    $default = GradingScheme::factory()->asDefault()->create();

    $this->actingAs(statusRuleAdmin())
        ->get(route('admin.status-colors'))
        ->assertRedirect(route('admin.status-colors.edit', $default));
});

it('shows one row per canonical color on the status colors page', function () {
    $scheme = GradingScheme::factory()->create();
    StatusRule::create(['grading_scheme_id' => $scheme->id, 'color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00']);

    $this->actingAs(statusRuleAdmin())
        ->get(route('admin.status-colors.edit', $scheme))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/status-colors/edit')
            ->where('scheme.id', $scheme->id)
            ->has('statusRules', 3)
            ->where('statusRules.0.color', 'Green')
            ->where('statusRules.0.min_score', '85.00')
            ->where('statusRules.1.color', 'Yellow')
            ->where('statusRules.1.min_score', null)
            ->where('statusRules.2.color', 'Red')
            ->has('schemes', 1)
        );
});

it('saves the whole status color set for a scheme', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(statusRuleAdmin())
        ->patch(route('admin.status-colors.update', $scheme), statusRulePayload())
        ->assertRedirect(route('admin.status-colors.edit', $scheme));

    expect(StatusRule::where('grading_scheme_id', $scheme->id)->count())->toBe(3)
        ->and(StatusRule::where('color', 'Green')->firstOrFail()->min_score)->toBe('85.00')
        ->and(StatusRule::where('color', 'Red')->firstOrFail()->label)->toBe('At Risk');
});

it('requires every canonical color exactly once', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), [
            'status_rules' => [
                ['color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
            ],
        ])
        ->assertSessionHasErrors('status_rules');

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), [
            'status_rules' => [
                ['color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00'],
                ['color' => 'Green', 'label' => 'Again', 'min_score' => '75.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
            ],
        ])
        ->assertSessionHasErrors('status_rules');
});

it('requires distinct minimums with the lowest starting at 0', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), statusRulePayload([
            'status_rules' => [
                ['color' => 'Green', 'label' => 'On Track', 'min_score' => '75.00'],
                ['color' => 'Yellow', 'label' => 'For Support', 'min_score' => '75.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
            ],
        ]))
        ->assertSessionHasErrors('status_rules');

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), statusRulePayload([
            'status_rules' => [
                ['color' => 'Green', 'label' => 'On Track', 'min_score' => '85.00'],
                ['color' => 'Yellow', 'label' => 'For Support', 'min_score' => '75.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '5.00'],
            ],
        ]))
        ->assertSessionHasErrors('status_rules');
});

it('rejects a blank label or an out-of-range minimum', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), statusRulePayload([
            'status_rules' => [
                ['color' => 'Green', 'label' => '', 'min_score' => '85.00'],
                ['color' => 'Yellow', 'label' => 'For Support', 'min_score' => '75.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
            ],
        ]))
        ->assertSessionHasErrors('status_rules.0.label');

    $this->actingAs(statusRuleAdmin())
        ->from(route('admin.status-colors.edit', $scheme))
        ->patch(route('admin.status-colors.update', $scheme), statusRulePayload([
            'status_rules' => [
                ['color' => 'Green', 'label' => 'On Track', 'min_score' => '100.01'],
                ['color' => 'Yellow', 'label' => 'For Support', 'min_score' => '75.00'],
                ['color' => 'Red', 'label' => 'At Risk', 'min_score' => '0.00'],
            ],
        ]))
        ->assertSessionHasErrors('status_rules.0.min_score');
});
