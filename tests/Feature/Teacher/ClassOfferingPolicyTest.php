<?php

use App\Enums\ClassPeriodStatus;
use App\Enums\UserRole;
use App\Models\ClassOffering;
use App\Models\ClassPeriod;
use App\Models\Enrollment;
use App\Models\GradingPeriod;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Grading\PeriodGradeService;
use Illuminate\Support\Facades\Gate;

it('lets a teacher work only on their own class offerings', function () {
    $owner = Teacher::factory()->create();
    $other = Teacher::factory()->create();
    $offering = ClassOffering::factory()->create(['teacher_id' => $owner->id]);

    expect(Gate::forUser($owner->user)->allows('teach', $offering))->toBeTrue()
        ->and(Gate::forUser($other->user)->allows('teach', $offering))->toBeFalse();
});

it('refuses a class that has no teacher assigned', function () {
    $teacher = Teacher::factory()->create();
    $offering = ClassOffering::factory()->create(['teacher_id' => null]);

    expect(Gate::forUser($teacher->user)->allows('teach', $offering))->toBeFalse();
});

it('refuses admins, students and guardians on the teacher worksheet', function (UserRole $role) {
    $offering = ClassOffering::factory()->create();
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('teach', $offering))->toBeFalse();
})->with([UserRole::Admin, UserRole::Student, UserRole::Guardian]);

it('knows which period statuses are editable', function () {
    expect(ClassPeriodStatus::NotStarted->isEditable())->toBeTrue()
        ->and(ClassPeriodStatus::Draft->isEditable())->toBeTrue()
        ->and(ClassPeriodStatus::Submitted->isEditable())->toBeFalse()
        ->and(ClassPeriodStatus::Approved->isEditable())->toBeFalse();
});

it('refuses to recompute a submitted period', function () {
    $period = ClassPeriod::create([
        'class_offering_id' => ClassOffering::factory()->create()->id,
        'grading_period_id' => GradingPeriod::factory()->create()->id,
        'status' => ClassPeriodStatus::Submitted,
    ]);

    expect(fn () => app(PeriodGradeService::class)->recompute($period, Enrollment::factory()->create()))
        ->toThrow(DomainException::class, 'submitted');
});
