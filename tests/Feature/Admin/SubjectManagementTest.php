<?php

use App\Enums\UserRole;
use App\Models\Subject;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function subjectAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function subjectPayload(array $overrides = []): array
{
    return array_merge([
        'code' => 'MATH7',
        'title' => 'Mathematics 7',
    ], $overrides);
}

it('sends guests to login for subjects', function () {
    $this->get(route('admin.subjects.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every subject action', function (UserRole $role) {
    $subject = Subject::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.subjects.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.subjects.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.subjects.store'), subjectPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.subjects.edit', $subject))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.subjects.update', $subject), [
        'code' => 'X1', 'title' => 'X',
    ])->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.subjects.deactivate', $subject))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.subjects.reactivate', $subject))->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists subjects for the admin, 15 per page', function () {
    $admin = subjectAdmin();
    Subject::factory()->create(['code' => 'MATH7', 'title' => 'Mathematics 7']);
    Subject::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.subjects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/subjects/index')
            ->has('subjects.data', 15)
            ->where('subjects.per_page', 15)
            ->where('subjects.total', 16)
            ->where('subjects.last_page', 2)
            ->where('filters.search', null)
        );
});

it('searches subjects by code or title', function () {
    $admin = subjectAdmin();
    Subject::factory()->create(['code' => 'MATH7', 'title' => 'Mathematics 7']);
    Subject::factory()->create(['code' => 'ENG7', 'title' => 'English 7']);

    $this->actingAs($admin)
        ->get(route('admin.subjects.index', ['search' => 'MATH7']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('subjects.data', 1)
            ->where('subjects.data.0.title', 'Mathematics 7')
        );

    $this->actingAs($admin)
        ->get(route('admin.subjects.index', ['search' => 'English']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('subjects.data', 1)
            ->where('subjects.data.0.code', 'ENG7')
            ->where('filters.search', 'English')
        );
});

it('shows the subject create page (create is not captured by subject routes)', function () {
    $this->actingAs(subjectAdmin())
        ->get(route('admin.subjects.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/subjects/create'));
});

it('creates an active subject', function () {
    $this->actingAs(subjectAdmin())
        ->post(route('admin.subjects.store'), subjectPayload())
        ->assertRedirect(route('admin.subjects.index'));

    expect(Subject::firstOrFail()->is_active)->toBeTrue();
});

it('rejects a duplicate subject code on create', function () {
    Subject::factory()->create(['code' => 'MATH7']);

    $this->actingAs(subjectAdmin())
        ->from(route('admin.subjects.create'))
        ->post(route('admin.subjects.store'), subjectPayload())
        ->assertSessionHasErrors('code')
        ->assertRedirect(route('admin.subjects.create'));
});

it('shows the subject edit page with only the fields it needs', function () {
    $subject = Subject::factory()->create(['code' => 'MATH7']);

    $this->actingAs(subjectAdmin())
        ->get(route('admin.subjects.edit', $subject))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/subjects/edit')
            ->where('subject.id', $subject->id)
            ->where('subject.code', 'MATH7')
            ->missing('subjects')
        );
});

it('updates a subject without letting the profile form change is_active', function () {
    $subject = Subject::factory()->create(['code' => 'MATH7', 'is_active' => true]);

    $this->actingAs(subjectAdmin())
        ->patch(route('admin.subjects.update', $subject), [
            'code' => 'MATH8',
            'title' => 'Mathematics 8',
            // Must be ignored: is_active changes only via deactivate/reactivate.
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.subjects.index'));

    expect($subject->fresh()->code)->toBe('MATH8')
        ->and($subject->fresh()->title)->toBe('Mathematics 8')
        ->and($subject->fresh()->is_active)->toBeTrue();
});

it('rejects a subject code already used by another subject on update', function () {
    Subject::factory()->create(['code' => 'ENG7']);
    $subject = Subject::factory()->create(['code' => 'MATH7']);

    $this->actingAs(subjectAdmin())
        ->from(route('admin.subjects.edit', $subject))
        ->patch(route('admin.subjects.update', $subject), [
            'code' => 'ENG7', 'title' => 'Mathematics 7',
        ])
        ->assertSessionHasErrors('code');
});

it('deactivates a subject without deleting it', function () {
    $subject = Subject::factory()->create();

    $this->actingAs(subjectAdmin())
        ->patch(route('admin.subjects.deactivate', $subject))
        ->assertRedirect(route('admin.subjects.edit', $subject));

    expect($subject->fresh())->not->toBeNull()
        ->and($subject->fresh()->is_active)->toBeFalse();
});

it('reactivates a subject', function () {
    $subject = Subject::factory()->inactive()->create();

    $this->actingAs(subjectAdmin())
        ->patch(route('admin.subjects.reactivate', $subject))
        ->assertRedirect(route('admin.subjects.edit', $subject));

    expect($subject->fresh()->is_active)->toBeTrue();
});
