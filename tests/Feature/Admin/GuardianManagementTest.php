<?php

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function guardianAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function guardianPayload(array $overrides = []): array
{
    return array_merge([
        // ASSUMPTION: guardians have no ID-number column, so the admin enters
        // the guardian's login username explicitly (lowercased on save).
        'username' => 'maria.santos',
        'full_name' => 'Maria Santos',
        'contact_no' => '09170000000',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ], $overrides);
}

it('sends guests to login for guardians', function () {
    $this->get(route('admin.guardians.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every guardian action, including linking students', function (UserRole $role) {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.guardians.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.guardians.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.guardians.store'), guardianPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.guardians.edit', $guardian))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.guardians.update', $guardian), [
        'username' => 'x.y', 'full_name' => 'X Y',
    ])->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.guardians.deactivate', $guardian))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.guardians.reactivate', $guardian))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.guardians.password.update', $guardian), [
        'password' => 'another-password-1', 'password_confirmation' => 'another-password-1',
    ])->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.guardians.students.store', $guardian), [
        'student_id' => $student->id, 'relationship' => 'Mother',
    ])->assertForbidden();
    $this->actingAs($outsider)->delete(route('admin.guardians.students.destroy', [$guardian, $student]))->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists guardians for the admin, 15 per page', function () {
    $admin = guardianAdmin();
    Guardian::factory()->create(['full_name' => 'Ana Reyes']);
    Guardian::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.guardians.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/guardians/index')
            ->has('guardians.data', 15)
            ->where('guardians.per_page', 15)
            ->where('guardians.total', 16)
            ->where('guardians.last_page', 2)
            ->where('guardians.data.0.user.role', 'guardian')
        );
});

it('searches guardians by name or username', function () {
    $admin = guardianAdmin();
    Guardian::factory()->create(['full_name' => 'Ana Reyes']);
    $target = Guardian::factory()->create(['full_name' => 'Maria Santos']);
    $target->user->update(['username' => 'santos.maria']);

    $this->actingAs($admin)
        ->get(route('admin.guardians.index', ['search' => 'Reyes']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('guardians.data', 1)
            ->where('guardians.data.0.full_name', 'Ana Reyes')
            ->where('filters.search', 'Reyes')
        );

    $this->actingAs($admin)
        ->get(route('admin.guardians.index', ['search' => 'santos.maria']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('guardians.data', 1)
            ->where('guardians.data.0.user.username', 'santos.maria')
        );
});

it('shows the guardian create page (create is not captured by guardian routes)', function () {
    $this->actingAs(guardianAdmin())
        ->get(route('admin.guardians.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/guardians/create'));
});

it('creates a guardian and their login account together', function () {
    $this->actingAs(guardianAdmin())
        ->post(route('admin.guardians.store'), guardianPayload(['username' => 'Maria.Santos']))
        ->assertRedirect(route('admin.guardians.index'));

    $guardian = Guardian::firstOrFail();
    $user = $guardian->user;

    expect($guardian->full_name)->toBe('Maria Santos')
        ->and($guardian->is_active)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Guardian)
        ->and($user->username)->toBe('maria.santos') // lowercased login username
        ->and($user->name)->toBe('Maria Santos')
        ->and($user->email)->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('new-password-123', $user->password))->toBeTrue();
});

it('rejects a duplicate guardian username on create', function () {
    User::factory()->create(['username' => 'maria.santos']);

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.create'))
        ->post(route('admin.guardians.store'), guardianPayload())
        ->assertSessionHasErrors('username')
        ->assertRedirect(route('admin.guardians.create'));
});

it('shows the guardian edit page with guardian, linked and available students', function () {
    $guardian = Guardian::factory()->create();
    $linked = Student::factory()->create(['first_name' => 'Kid', 'last_name' => 'Linked']);
    $available = Student::factory()->create(['first_name' => 'Kid', 'last_name' => 'Available']);
    $guardian->students()->attach($linked, ['relationship' => 'Mother']);

    $this->actingAs(guardianAdmin())
        ->get(route('admin.guardians.edit', $guardian))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/guardians/edit')
            ->where('guardian.id', $guardian->id)
            ->where('guardian.user.username', $guardian->user->username)
            ->has('linked_students', 1)
            ->where('linked_students.0.id', $linked->id)
            ->where('linked_students.0.relationship', 'Mother')
            ->has('available_students', 1)
            ->where('available_students.0.id', $available->id)
            ->missing('guardians')
        );
});

it('updates a guardian and keeps their login name and username in sync', function () {
    $guardian = Guardian::factory()->create();

    $this->actingAs(guardianAdmin())
        ->patch(route('admin.guardians.update', $guardian), [
            'username' => 'New.Name',
            'full_name' => 'Renamed Guardian',
            'contact_no' => '09171111111',
        ])
        ->assertRedirect(route('admin.guardians.index'));

    $guardian->refresh();

    expect($guardian->full_name)->toBe('Renamed Guardian')
        ->and($guardian->contact_no)->toBe('09171111111')
        ->and($guardian->user->username)->toBe('new.name')
        ->and($guardian->user->name)->toBe('Renamed Guardian');
});

it('rejects a username already used by another account on guardian update', function () {
    User::factory()->create(['username' => 'taken.name']);
    $guardian = Guardian::factory()->create();

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.edit', $guardian))
        ->patch(route('admin.guardians.update', $guardian), [
            'username' => 'taken.name', 'full_name' => 'A B',
        ])
        ->assertSessionHasErrors('username');
});

it('deactivating a guardian also deactivates their user, without deleting either', function () {
    $guardian = Guardian::factory()->create();

    $this->actingAs(guardianAdmin())
        ->patch(route('admin.guardians.deactivate', $guardian))
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect($guardian->fresh())->not->toBeNull()
        ->and($guardian->fresh()->is_active)->toBeFalse()
        ->and($guardian->user->fresh()->is_active)->toBeFalse();
});

it('reactivating a guardian also reactivates their user', function () {
    $guardian = Guardian::factory()->inactive()->create();

    $this->actingAs(guardianAdmin())
        ->patch(route('admin.guardians.reactivate', $guardian))
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect($guardian->fresh()->is_active)->toBeTrue()
        ->and($guardian->user->fresh()->is_active)->toBeTrue();
});

it('does not let an admin deactivate themselves via a guardian profile', function () {
    $admin = guardianAdmin();
    $ownGuardian = Guardian::factory()->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->patch(route('admin.guardians.deactivate', $ownGuardian))
        ->assertForbidden();

    expect($ownGuardian->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->is_active)->toBeTrue();
});

it('lets the admin reset a guardian password', function () {
    $guardian = Guardian::factory()->create();

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.edit', $guardian))
        ->patch(route('admin.guardians.password.update', $guardian), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'reset-password-9',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect(Hash::check('reset-password-9', $guardian->user->fresh()->password))->toBeTrue();
});

it('requires a confirmed, valid password when resetting a guardian password', function () {
    $guardian = Guardian::factory()->create();
    $oldHash = $guardian->user->password;

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.edit', $guardian))
        ->patch(route('admin.guardians.password.update', $guardian), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'different-password',
        ])
        ->assertSessionHasErrors('password');

    expect($guardian->user->fresh()->password)->toBe($oldHash);
});

it('links a student to a guardian with a relationship', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();

    $this->actingAs(guardianAdmin())
        ->post(route('admin.guardians.students.store', $guardian), [
            'student_id' => $student->id,
            'relationship' => 'Mother',
        ])
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect($guardian->students()->where('students.id', $student->id)->first()?->pivot->relationship)
        ->toBe('Mother');
});

it('allows linking a student without a relationship', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();

    $this->actingAs(guardianAdmin())
        ->post(route('admin.guardians.students.store', $guardian), [
            'student_id' => $student->id,
        ])
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect($guardian->students()->where('students.id', $student->id)->exists())->toBeTrue();
});

it('rejects linking a student who is already linked', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();
    $guardian->students()->attach($student, ['relationship' => 'Mother']);

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.edit', $guardian))
        ->post(route('admin.guardians.students.store', $guardian), [
            'student_id' => $student->id,
            'relationship' => 'Father',
        ])
        ->assertSessionHasErrors('student_id');

    expect($guardian->students()->count())->toBe(1)
        ->and($guardian->students()->first()->pivot->relationship)->toBe('Mother');
});

it('rejects linking a student that does not exist', function () {
    $guardian = Guardian::factory()->create();

    $this->actingAs(guardianAdmin())
        ->from(route('admin.guardians.edit', $guardian))
        ->post(route('admin.guardians.students.store', $guardian), [
            'student_id' => 999999,
        ])
        ->assertSessionHasErrors('student_id');
});

it('unlinks a student from a guardian without deleting either person', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();
    $guardian->students()->attach($student, ['relationship' => 'Mother']);

    $this->actingAs(guardianAdmin())
        ->delete(route('admin.guardians.students.destroy', [$guardian, $student]))
        ->assertRedirect(route('admin.guardians.edit', $guardian));

    expect($guardian->students()->count())->toBe(0)
        ->and($guardian->fresh())->not->toBeNull()
        ->and($student->fresh())->not->toBeNull();
});

it('returns 404 when unlinking a student who is not linked', function () {
    $guardian = Guardian::factory()->create();
    $student = Student::factory()->create();

    $this->actingAs(guardianAdmin())
        ->delete(route('admin.guardians.students.destroy', [$guardian, $student]))
        ->assertNotFound();
});
