<?php

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function studentAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function studentPayload(array $overrides = []): array
{
    return array_merge([
        'student_no' => 'S1001',
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'contact_no' => '09170000000',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ], $overrides);
}

it('sends guests to login', function () {
    $this->get(route('admin.students.index'))->assertRedirect('/login');
});

it('keeps non-admins out of every student action', function (UserRole $role) {
    $student = Student::factory()->create();
    $outsider = User::factory()->create(['role' => $role]);

    $this->actingAs($outsider)->get(route('admin.students.index'))->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.students.create'))->assertForbidden();
    $this->actingAs($outsider)->post(route('admin.students.store'), studentPayload())->assertForbidden();
    $this->actingAs($outsider)->get(route('admin.students.edit', $student))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.students.update', $student), [
        'student_no' => 'S9999', 'first_name' => 'X', 'last_name' => 'Y',
    ])->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.students.deactivate', $student))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.students.reactivate', $student))->assertForbidden();
    $this->actingAs($outsider)->patch(route('admin.students.password.update', $student), [
        'password' => 'another-password-1', 'password_confirmation' => 'another-password-1',
    ])->assertForbidden();
})->with([UserRole::Teacher, UserRole::Student, UserRole::Guardian]);

it('lists students for the admin, 15 per page', function () {
    $admin = studentAdmin();
    Student::factory()->create(['first_name' => 'Ana', 'last_name' => 'Santos']);
    Student::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/index')
            ->has('students.data', 15)
            ->where('students.per_page', 15)
            ->where('students.total', 16)
            ->where('students.last_page', 2)
            ->where('filters.search', null)
        );
});

it('searches students by student number or name', function () {
    $admin = studentAdmin();
    Student::factory()->create(['student_no' => 'S4001', 'first_name' => 'Zzz', 'last_name' => 'Quezon']);
    Student::factory()->create(['student_no' => 'S4002', 'first_name' => 'Ana', 'last_name' => 'Santos']);
    Student::factory()->create(['student_no' => 'S4003', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz']);

    // By (partial) student number.
    $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => '4001']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.student_no', 'S4001')
            ->where('filters.search', '4001')
        );

    // By last name.
    $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => 'Santos']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.student_no', 'S4002')
        );

    // By full name ("first last").
    $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => 'Juan Dela']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.student_no', 'S4003')
        );

    // No match: empty page, not an error.
    $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => 'no-such-student']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 0)
            ->where('students.total', 0)
        );
});

it('treats search wildcards literally when searching students', function () {
    $admin = studentAdmin();
    Student::factory()->create(['student_no' => 'S_1']);
    Student::factory()->create(['student_no' => 'SX1']);

    $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => 'S_1']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.student_no', 'S_1')
        );
});

it('keeps the search term in student page links', function () {
    $admin = studentAdmin();
    Student::factory()->count(16)->create(['last_name' => 'Santos']);

    $response = $this->actingAs($admin)
        ->get(route('admin.students.index', ['search' => 'Santos', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.total', 16)
            ->where('students.current_page', 2)
            ->where('filters.search', 'Santos')
        );

    $links = $response->viewData('page')['props']['students']['links'];
    $urls = implode(' ', array_column($links, 'url'));

    expect($urls)->toContain('search=Santos')
        ->and($urls)->toContain('page=1');
});

it('shows the create page (create is not captured by student routes)', function () {
    $this->actingAs(studentAdmin())
        ->get(route('admin.students.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/students/create'));
});

it('creates a student and their login account together', function () {
    $this->actingAs(studentAdmin())
        ->post(route('admin.students.store'), studentPayload())
        ->assertRedirect(route('admin.students.index'));

    $student = Student::firstOrFail();
    $user = $student->user;

    expect($student->student_no)->toBe('S1001')
        ->and($student->is_active)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Student)
        ->and($user->username)->toBe('s1001') // decision 2: lowercase student ID is the username
        ->and($user->name)->toBe('Juan Dela Cruz')
        ->and($user->email)->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('new-password-123', $user->password))->toBeTrue();
});

it('rejects a duplicate student number on create', function () {
    Student::factory()->create(['student_no' => 'S1001']);

    $this->actingAs(studentAdmin())
        ->from(route('admin.students.create'))
        ->post(route('admin.students.store'), studentPayload())
        ->assertSessionHasErrors('student_no')
        ->assertRedirect(route('admin.students.create'));
});

it('shows the edit page with only the fields it needs', function () {
    $student = Student::factory()->create();

    $this->actingAs(studentAdmin())
        ->get(route('admin.students.edit', $student))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/edit')
            ->where('student.id', $student->id)
            ->where('student.student_no', $student->student_no)
            ->where('student.user.username', $student->user->username)
            ->missing('students')
        );
});

it('updates a student and keeps their username in sync with the student number', function () {
    $student = Student::factory()->create();

    $this->actingAs(studentAdmin())
        ->patch(route('admin.students.update', $student), [
            'student_no' => 'S2002',
            'first_name' => 'Maria',
            'last_name' => 'Clara',
            'contact_no' => '09171111111',
        ])
        ->assertRedirect(route('admin.students.index'));

    $student->refresh();

    expect($student->first_name)->toBe('Maria')
        ->and($student->contact_no)->toBe('09171111111')
        ->and($student->user->username)->toBe('s2002')
        ->and($student->user->name)->toBe('Maria Clara');
});

it('rejects a student number already used by another student on update', function () {
    Student::factory()->create(['student_no' => 'S2002']);
    $student = Student::factory()->create();

    $this->actingAs(studentAdmin())
        ->from(route('admin.students.edit', $student))
        ->patch(route('admin.students.update', $student), [
            'student_no' => 'S2002', 'first_name' => 'A', 'last_name' => 'B',
        ])
        ->assertSessionHasErrors('student_no');
});

it('deactivating a student also deactivates their user, without deleting either', function () {
    $student = Student::factory()->create();

    $this->actingAs(studentAdmin())
        ->patch(route('admin.students.deactivate', $student))
        ->assertRedirect(route('admin.students.edit', $student));

    expect($student->fresh())->not->toBeNull()
        ->and($student->fresh()->is_active)->toBeFalse()
        ->and($student->user->fresh()->is_active)->toBeFalse();
});

it('reactivating a student also reactivates their user', function () {
    $student = Student::factory()->inactive()->create();

    $this->actingAs(studentAdmin())
        ->patch(route('admin.students.reactivate', $student))
        ->assertRedirect(route('admin.students.edit', $student));

    expect($student->fresh()->is_active)->toBeTrue()
        ->and($student->user->fresh()->is_active)->toBeTrue();
});

it('does not let an admin deactivate themselves', function () {
    $admin = studentAdmin();
    // Pathological record: a student profile pointing at the acting admin's own user.
    $ownStudent = Student::factory()->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->patch(route('admin.students.deactivate', $ownStudent))
        ->assertForbidden();

    expect($ownStudent->fresh()->is_active)->toBeTrue()
        ->and($admin->fresh()->is_active)->toBeTrue();
});

it('lets the admin reset a student password', function () {
    $student = Student::factory()->create();

    $this->actingAs(studentAdmin())
        ->from(route('admin.students.edit', $student))
        ->patch(route('admin.students.password.update', $student), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'reset-password-9',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.students.edit', $student));

    expect(Hash::check('reset-password-9', $student->user->fresh()->password))->toBeTrue();
});

it('requires a confirmed, valid password when resetting', function () {
    $student = Student::factory()->create();
    $oldHash = $student->user->password;

    $this->actingAs(studentAdmin())
        ->from(route('admin.students.edit', $student))
        ->patch(route('admin.students.password.update', $student), [
            'password' => 'reset-password-9',
            'password_confirmation' => 'different-password',
        ])
        ->assertSessionHasErrors('password');

    expect($student->user->fresh()->password)->toBe($oldHash);
});
