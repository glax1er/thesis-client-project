<?php

use App\Enums\UserRole;
use App\Models\GradeScaleRow;
use App\Models\GradingScheme;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function gradeScaleAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function gradeScaleTransmutationRow(GradingScheme $scheme, string $min, string $term): GradeScaleRow
{
    return GradeScaleRow::create([
        'grading_scheme_id' => $scheme->id,
        'type' => GradeScaleRow::TYPE_TRANSMUTATION,
        'min_score' => $min,
        'numeric_equivalent' => $term,
    ]);
}

function gradeScaleDescriptorRow(GradingScheme $scheme, string $min, string $label): GradeScaleRow
{
    return GradeScaleRow::create([
        'grading_scheme_id' => $scheme->id,
        'type' => GradeScaleRow::TYPE_DESCRIPTOR,
        'min_score' => $min,
        'descriptive_equivalent' => $label,
    ]);
}

it('sends guests to login for the grade scale screens', function () {
    $scheme = GradingScheme::factory()->create();

    $this->get(route('admin.grade-scale'))->assertRedirect('/login');
    $this->get(route('admin.grade-scale.edit', $scheme))->assertRedirect('/login');
});

it('keeps non-admins out of the grade scale screens', function (UserRole $role) {
    $scheme = GradingScheme::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.grade-scale'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.grade-scale.edit', $scheme))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.grade-scale.update', $scheme), [])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('redirects the grade scale landing to the default scheme, or creation when none exists', function () {
    $this->actingAs(gradeScaleAdmin())
        ->get(route('admin.grade-scale'))
        ->assertRedirect(route('admin.grading-schemes.create'));

    $other = GradingScheme::factory()->create(['name' => 'AAA Other']);
    $default = GradingScheme::factory()->asDefault()->create(['name' => 'ZZZ Default']);

    $this->actingAs(gradeScaleAdmin())
        ->get(route('admin.grade-scale'))
        ->assertRedirect(route('admin.grade-scale.edit', $default));

    expect($other)->not->toBeNull();
});

it('shows transmutation rows, descriptor rows and the scheme switch on the grade scale page', function () {
    $scheme = GradingScheme::factory()->create(['name' => 'SHS 2026-27', 'uses_transmutation' => true]);
    GradingScheme::factory()->create(['name' => 'Second Scheme']);
    gradeScaleTransmutationRow($scheme, '0.00', '60');
    gradeScaleTransmutationRow($scheme, '70.00', '75');
    gradeScaleDescriptorRow($scheme, '0.00', 'Beginning');
    gradeScaleDescriptorRow($scheme, '75.00', 'Developing');

    $this->actingAs(gradeScaleAdmin())
        ->get(route('admin.grade-scale.edit', $scheme))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/grade-scale/edit')
            ->where('scheme.id', $scheme->id)
            ->where('scheme.uses_transmutation', true)
            ->has('transmutationRows', 2)
            ->where('transmutationRows.0.min_score', '0.00')
            ->where('transmutationRows.0.numeric_equivalent', '60.00')
            ->has('descriptorRows', 2)
            ->where('descriptorRows.1.descriptive_equivalent', 'Developing')
            ->has('schemes', 2)
        );
});

it('saves the transmutation switch, edits rows in place and adds a descriptor row', function () {
    $scheme = GradingScheme::factory()->create(['uses_transmutation' => true]);
    $row = gradeScaleTransmutationRow($scheme, '0.00', '60');
    $descriptor = gradeScaleDescriptorRow($scheme, '0.00', 'Beginning');

    $this->actingAs(gradeScaleAdmin())
        ->patch(route('admin.grade-scale.update', $scheme), [
            'uses_transmutation' => false,
            'transmutation_rows' => [
                ['id' => $row->id, 'min_score' => '0.00', 'numeric_equivalent' => '60'],
                // Blank adder row: ignored.
                ['id' => '', 'min_score' => '', 'numeric_equivalent' => ''],
            ],
            'descriptor_rows' => [
                ['id' => $descriptor->id, 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
                ['id' => '', 'min_score' => '75.00', 'descriptive_equivalent' => 'Developing'],
            ],
        ])
        ->assertRedirect(route('admin.grade-scale.edit', $scheme));

    expect($scheme->fresh()->uses_transmutation)->toBeFalse()
        ->and(GradeScaleRow::where('type', GradeScaleRow::TYPE_TRANSMUTATION)->count())->toBe(1)
        ->and(GradeScaleRow::where('type', GradeScaleRow::TYPE_DESCRIPTOR)->count())->toBe(2)
        ->and(GradeScaleRow::where('descriptive_equivalent', 'Developing')->exists())->toBeTrue();
});

it('rejects duplicate min scores within a row type', function () {
    $scheme = GradingScheme::factory()->create();
    gradeScaleTransmutationRow($scheme, '70.00', '75');

    $this->actingAs(gradeScaleAdmin())
        ->from(route('admin.grade-scale.edit', $scheme))
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => '', 'min_score' => '70.00', 'numeric_equivalent' => '75'],
                ['id' => '', 'min_score' => '70.00', 'numeric_equivalent' => '76'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertSessionHasErrors('transmutation_rows');
});

it('requires the lowest row of each present type to start at 0', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(gradeScaleAdmin())
        ->from(route('admin.grade-scale.edit', $scheme))
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => '', 'min_score' => '10.00', 'numeric_equivalent' => '60'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertSessionHasErrors('transmutation_rows');

    $this->actingAs(gradeScaleAdmin())
        ->from(route('admin.grade-scale.edit', $scheme))
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => '', 'min_score' => '0.00', 'numeric_equivalent' => '60'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '5.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertSessionHasErrors('descriptor_rows');
});

it('allows the same min score in different row types (uniqueness is per type)', function () {
    $scheme = GradingScheme::factory()->create();

    $this->actingAs(gradeScaleAdmin())
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => '', 'min_score' => '0.00', 'numeric_equivalent' => '60'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertRedirect(route('admin.grade-scale.edit', $scheme));
});

it('rejects a row id belonging to another scheme and out-of-range values', function () {
    $scheme = GradingScheme::factory()->create();
    $foreign = gradeScaleTransmutationRow(GradingScheme::factory()->create(), '0.00', '60');

    $this->actingAs(gradeScaleAdmin())
        ->from(route('admin.grade-scale.edit', $scheme))
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => $foreign->id, 'min_score' => '0.00', 'numeric_equivalent' => '60'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertSessionHasErrors('transmutation_rows.0.id');

    $this->actingAs(gradeScaleAdmin())
        ->from(route('admin.grade-scale.edit', $scheme))
        ->patch(route('admin.grade-scale.update', $scheme), [
            'transmutation_rows' => [
                ['id' => '', 'min_score' => '0.00', 'numeric_equivalent' => '100.01'],
            ],
            'descriptor_rows' => [
                ['id' => '', 'min_score' => '0.00', 'descriptive_equivalent' => 'Beginning'],
            ],
        ])
        ->assertSessionHasErrors('transmutation_rows.0.numeric_equivalent');
});
