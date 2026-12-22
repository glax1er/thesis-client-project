<?php

use App\Enums\UserRole;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;

it('sends each role to its own home', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect($role->home());
})->with(UserRole::cases());

it('keeps a teacher out of admin pages', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);

    $this->actingAs($teacher)->get('/teacher')->assertOk();
    $this->actingAs($teacher)->get('/admin')->assertForbidden();
});

it('keeps students and guardians out of each other\'s pages', function () {
    $student = Student::factory()->create()->user;
    $guardian = Guardian::factory()->create()->user;

    $this->actingAs($student)->get('/student')->assertOk();
    $this->actingAs($student)->get('/guardian')->assertForbidden();
    $this->actingAs($guardian)->get('/guardian')->assertOk();
    $this->actingAs($guardian)->get('/student')->assertForbidden();
});

it('sends guests to login', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('logs out a deactivated user on the next request', function () {
    $user = User::factory()->create(['role' => UserRole::Teacher, 'is_active' => false]);

    $this->actingAs($user)->get('/teacher')->assertRedirect('/login');
    $this->assertGuest();
});

it('ignores a remembered url that belongs to another role', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);

    $this->get('/admin');

    $this->post('/login', [
        'username' => $teacher->username,
        'password' => 'password',
    ])->assertRedirect('/teacher');
});
