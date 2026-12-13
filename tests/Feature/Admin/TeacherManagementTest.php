<?php

use App\Enums\UserRole;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function teacherAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function teacherPayload(array $overrides = []): array
{
    return array_merge([
        'employee_no' => 'T1001',
        'full_name' => 'Maria Clara Santos',
        'contact_no' => '09170000000',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ], $overrides);
}

it('sends guests to login for teachers', function () {
    $this->get(route('admin.teachers.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every teacher action', function (UserRole $role) {
    $teacher = Teacher::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.teachers.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.teachers.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.teachers.store'), teacherPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.teachers.edit', $teacher))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.teachers.update', $teacher), [
        'employee_no' => 'T9999', 'full_name' => 'X Y',
    ])->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.teachers.deactivate', $teacher))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.teachers.reactivate', $teacher))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.teachers.password.update', $teacher), [
        'password' => 'another-password-1', 'password_confirmation' => 'another-password-1',
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists teachers for the admin, 15 per page', function () {
    $admin = teacherAdmin();
    Teacher::factory()->create(['full_name' => 'Ana Santos', 'employee_no' => 'T2001']);
    Teacher::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.teachers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/teachers/index')
            ->has('teachers.data', 15)
            ->where('teachers.per_page', 15)
            ->where('teachers.total', 16)
            ->where('teachers.last_page', 2)
            ->where('filters.search', null)
        );
});

it('searches teachers by employee number or name', function () {
    $admin = teacherAdmin();
    Teacher::factory()->create(['employee_no' => 'T3001', 'full_name' => 'Zzz Quezon']);
    Teacher::factory()->create(['employee_no' => 'T3002', 'full_name' => 'Ana Santos']);

    $this->actingAs($admin)
        ->get(route('admin.teachers.index', ['search' => 'T3001']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('teachers.data', 1)
            ->where('teachers.data.0.employee_no', 'T3001')
            ->where('filters.search', 'T3001')
        );

    $this->actingAs($admin)
        ->get(route('admin.teachers.index', ['search' => 'Santos']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('teachers.data', 1)
            ->where('teachers.data.0.full_name', 'Ana Santos')
        );
});

it('keeps the search term in teacher page links', function () {
    $admin = teacherAdmin();
    Teacher::factory()->count(16)->create(['full_name' => 'Santos Teacher']);

    $response = $this->actingAs($admin)
        ->get(route('admin.teachers.index', ['search' => 'Santos', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('teachers.data', 1)
            ->where('teachers.total', 16)
        );

    $links = $response->viewData('page')['props']['teachers']['links'];
    $urls = implode(' ', array_column($links, 'url'));

    expect($urls)->toContain('search=Santos')
        ->and($urls)->toContain('page=1');
});

it('shows the teacher create page (create is not captured by teacher routes)', function () {
    $this->actingAs(teacherAdmin())
        ->get(route('admin.teachers.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/teachers/create'));
});

it('creates a teacher and their login account together', function () {
    $this->actingAs(teacherAdmin())
        ->post(route('admin.teachers.store'), teacherPayload())
        ->assertRedirect(route('admin.teachers.index'));

    $teacher = Teacher::firstOrFail();
    $user = $teacher->user;

    expect($teacher->employee_no)->toBe('T1001')
        ->and($teacher->is_active)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Teacher)
        ->and($user->username)->toBe('t1001') // ASSUMPTION: lowercase employee number is the username
        ->and($user->name)->toBe('Maria Clara Santos')
        ->and($user->email)->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('new-password-123', $user->password))->toBeTrue();
});

it('rejects a duplicate employee number on create', function () {
    Teacher::factory()->create(['employee_no' => 'T1001']);

    $this->actingAs(teacherAdmin())
        ->from(route('admin.teachers.create'))
        ->post(route('admin.teachers.store'), teacherPayload())
        ->assertSessionHasErrors('employee_no')
        ->assertRedirect(route('admin.teachers.create'));
});

it('rejects an employee number that collides with another username on create', function () {
    User::factory()->create(['username' => 't2002']);

    $this->actingAs(teacherAdmin())
        ->from(route('admin.teachers.create'))
        ->post(route('admin.teachers.store'), teacherPayload(['employee_no' => 'T2002']))
        ->assertSessionHasErrors('employee_no');
});

it('shows the teacher edit page with only the fields it needs', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs(teacherAdmin())
        ->get(route('admin.teachers.edit', $teacher))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/teachers/edit')
            ->where('teacher.id', $teacher->id)
            ->where('teacher.employee_no', $teacher->employee_no)
            ->where('teacher.user.username', $teacher->user->username)
            ->missing('teachers')
        );
});

it('updates a teacher and keeps their username in sync with the employee number', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs(teacherAdmin())
        ->patch(route('admin.teachers.update', $teacher), [
            'employee_no' => 'T2002',
            'full_name' => 'Renamed Teacher',
            'contact_no' => '09171111111',
        ])
        ->assertRedirect(route('admin.teachers.index'));

    $teacher->refresh();

    expect($teacher->full_name)->toBe('Renamed Teacher')
        ->and($teacher->contact_no)->toBe('09171111111')
        ->and($teacher->user->username)->toBe('t2002')
        ->and($teacher->user->name)->toBe('Renamed Teacher');
});

it('rejects an employee number already used by another teacher on update', function () {
    Teacher::factory()->create(['employee_no' => 'T2002']);
    $teacher = Teacher::factory()->create();

    $this->actingAs(teacherAdmin())
        ->from(route('admin.teachers.edit', $teacher))
        ->patch(route('admin.teachers.update', $teacher), [
            'employee_no' => 'T2002', 'full_name' => 'A B',
        ])
        ->assertSessionHasErrors('employee_no');
});

it('deactivating a teacher also deactivates their user, without deleting either', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs(teacherAdmin())
        ->patch(route('admin.teachers.deactivate', $teacher))
        ->assertRedirect(route('admin.teachers.edit', $teacher));

    expect($teacher->fresh())->not->toBeNull()
        ->and($teacher->fresh()->is_active)->toBeFalse()
        ->and($teacher->user->fresh()->is_active)->toBeFalse();
});

it('reactivating a teacher also reactivates their user', function () {
    $teacher = Teacher::factory()->inactive()->create();

    $this->actingAs(teacherAdmin())
        ->patch(route('admin.teachers.reactivate', $teacher))
        ->assertRedirect(route('admin.teachers.edit', $teacher));

    expect($teacher->fresh()->is_active)->toBeTrue()
        ->and($teacher->user->fresh()->is_active)->toBeTrue();
});

it('does not let an admin deactivate themselves via a teacher profile', function () {
    $admin = teacherAdmin();
    $ownTeacher = Teacher::factory()->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->patch(route('admin.teachers.deactivate', $ownTeacher))
        ->assertForbidden();

    expect($ownTeacher->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->is_active)->toBeTrue();
});

it('lets the admin reset a teacher password', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs(teacherAdmin())
        ->from(route('admin.teachers.edit', $teacher))
        ->patch(route('admin.teachers.password.update', $teacher), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'reset-password-9',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.teachers.edit', $teacher));

    expect(Hash::check('reset-password-9', $teacher->user->fresh()->password))->toBeTrue();
});

it('requires a confirmed, valid password when resetting a teacher password', function () {
    $teacher = Teacher::factory()->create();
    $oldHash = $teacher->user->password;

    $this->actingAs(teacherAdmin())
        ->from(route('admin.teachers.edit', $teacher))
        ->patch(route('admin.teachers.password.update', $teacher), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'different-password',
        ])
        ->assertSessionHasErrors('password');

    expect($teacher->user->fresh()->password)->toBe($oldHash);
});
