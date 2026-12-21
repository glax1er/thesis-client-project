<?php

use App\Models\ClassOffering;
use App\Models\ClassStatusRule;
use App\Models\StatusRule;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../../Helpers/worksheet.php';

function classStatusRules(array $s): array
{
    foreach ([['Red', 0], ['Yellow', 75], ['Green', 85]] as [$color, $minimum]) {
        StatusRule::create([
            'grading_scheme_id' => $s['scheme']->id,
            'color' => $color,
            'label' => $color,
            'min_score' => $minimum,
        ]);
    }

    return [
        ['color' => 'Green', 'label' => 'On track', 'min_score' => 90],
        ['color' => 'Yellow', 'label' => 'Watch', 'min_score' => 75],
        ['color' => 'Red', 'label' => 'Needs support', 'min_score' => 0],
    ];
}

it('shows the scheme defaults and an unset class override', function () {
    $s = worksheetSetup();
    classStatusRules($s);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.class-offerings.status-rules.edit', $s['offering']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/class-offerings/status-rules')
            ->where('use_scheme_defaults', true)
            ->has('status_rules', 3)
            ->where('defaults.0.min_score', '85.00'));
});

it('links to class-specific status colors from the class offering editor', function () {
    $s = worksheetSetup();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.class-offerings.edit', $s['offering']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('statusRulesUrl', route('admin.class-offerings.status-rules.edit', $s['offering'], false)));
});

it('saves a complete class override and makes it effective for that class only', function () {
    $s = worksheetSetup();
    classStatusRules($s);
    $rows = [
        ['color' => 'Green', 'label' => 'Excellent', 'min_score' => 90],
        ['color' => 'Yellow', 'label' => 'Watch', 'min_score' => 75],
        ['color' => 'Red', 'label' => 'Support', 'min_score' => 0],
    ];
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch(route('admin.class-offerings.status-rules.update', $s['offering']), [
        'use_scheme_defaults' => false,
        'status_rules' => $rows,
    ])->assertRedirect();

    expect(ClassStatusRule::where('class_offering_id', $s['offering']->id)->count())->toBe(3)
        ->and($s['offering']->fresh()->statusFor(88))->toBe('Yellow')
        ->and(ClassOffering::factory()->create(['grading_scheme_id' => $s['scheme']->id])->statusFor(88))->toBe('Green');
});

it('rejects partial, duplicate, or non-zero-based override sets without changing anything', function (array $rows) {
    $s = worksheetSetup();
    classStatusRules($s);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch(route('admin.class-offerings.status-rules.update', $s['offering']), [
        'use_scheme_defaults' => false,
        'status_rules' => $rows,
    ])->assertSessionHasErrors('status_rules');

    expect(ClassStatusRule::where('class_offering_id', $s['offering']->id)->count())->toBe(0);
})->with([
    'missing Green' => [[
        ['color' => 'Yellow', 'label' => 'Watch', 'min_score' => 75],
        ['color' => 'Red', 'label' => 'Support', 'min_score' => 0],
    ]],
    'duplicate color' => [[
        ['color' => 'Green', 'label' => 'A', 'min_score' => 90],
        ['color' => 'Green', 'label' => 'B', 'min_score' => 75],
        ['color' => 'Red', 'label' => 'C', 'min_score' => 0],
    ]],
    'lowest is not zero' => [[
        ['color' => 'Green', 'label' => 'A', 'min_score' => 90],
        ['color' => 'Yellow', 'label' => 'B', 'min_score' => 80],
        ['color' => 'Red', 'label' => 'C', 'min_score' => 1],
    ]],
]);

it('clears all override rows when returning to scheme defaults', function () {
    $s = worksheetSetup();
    $rows = classStatusRules($s);
    foreach ($rows as $row) {
        ClassStatusRule::create(['class_offering_id' => $s['offering']->id] + $row);
    }
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->patch(route('admin.class-offerings.status-rules.update', $s['offering']), [
        'use_scheme_defaults' => true,
    ])->assertRedirect();

    expect(ClassStatusRule::where('class_offering_id', $s['offering']->id)->count())->toBe(0);
});

it('keeps non-admins out of class status-rule management', function () {
    $s = worksheetSetup();
    $teacher = $s['teacher']->user;

    $this->actingAs($teacher)
        ->get(route('admin.class-offerings.status-rules.edit', $s['offering']))
        ->assertForbidden();
    $this->actingAs($teacher)
        ->patch(route('admin.class-offerings.status-rules.update', $s['offering']), ['use_scheme_defaults' => true])
        ->assertForbidden();
});
