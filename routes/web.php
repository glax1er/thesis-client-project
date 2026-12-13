<?php

use App\Http\Controllers\Admin\StudentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public landing page.
// KEEP YOUR OWN version of this route if it differs (for example, if it passes props to welcome.tsx).
Route::get('/', fn () => Inertia::render('welcome'))->name('home');

// "dashboard" keeps its old name because the sidebar and the post-login redirect point at it.
// It no longer shows a page. It forwards each user to their own role's home.
Route::get('dashboard', fn (Request $request) => redirect($request->user()->role->home()))
    ->middleware('auth')
    ->name('dashboard');

// One group per role. "auth" = must be logged in, "role:x" = must have that role.
// Every page added inside a group inherits both checks automatically.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => Inertia::render('role-home', ['title' => 'Admin']))->name('home');

    // Students. "create" is registered before "{student}" routes so it is
    // never captured as a student id/parameter.
    Route::get('students', [StudentController::class, 'index'])->name('students.index');
    Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('students', [StudentController::class, 'store'])->name('students.store');
    Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::patch('students/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::patch('students/{student}/deactivate', [StudentController::class, 'deactivate'])->name('students.deactivate');
    Route::patch('students/{student}/reactivate', [StudentController::class, 'reactivate'])->name('students.reactivate');
    Route::patch('students/{student}/password', [StudentController::class, 'resetPassword'])->name('students.password.update');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', fn () => Inertia::render('role-home', ['title' => 'Faculty']))->name('home');
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', fn () => Inertia::render('role-home', ['title' => 'Student']))->name('home');
});

Route::middleware(['auth', 'role:guardian'])->prefix('guardian')->name('guardian.')->group(function () {
    Route::get('/', fn () => Inertia::render('role-home', ['title' => 'Parent']))->name('home');
});

require __DIR__.'/settings.php';