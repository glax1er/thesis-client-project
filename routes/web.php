<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClassOfferingController;
use App\Http\Controllers\Admin\ClassPeriodApprovalController;
use App\Http\Controllers\Admin\ClassStatusRuleController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\GradeComponentController;
use App\Http\Controllers\Admin\GradeScaleController;
use App\Http\Controllers\Admin\GradingPeriodController;
use App\Http\Controllers\Admin\GradingSchemeController;
use App\Http\Controllers\Admin\GuardianController;
use App\Http\Controllers\Admin\InterventionController;
use App\Http\Controllers\Admin\MessageTemplateController;
use App\Http\Controllers\Admin\NotificationDeliveryController;
use App\Http\Controllers\Admin\SchoolYearController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StatusRuleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\WeightProfileController;
use App\Http\Controllers\Guardian\GuardianPortalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\StudentPortalController;
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\ClassSummaryController;
use App\Http\Controllers\Teacher\PeriodPostController;
use App\Http\Controllers\Teacher\ScoreController;
use App\Http\Controllers\Teacher\StudentInterventionController;
use App\Http\Controllers\Teacher\SubjectLoadController;
use App\Http\Controllers\Teacher\WorksheetController;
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
Route::middleware(['auth', 'role:admin', 'throttle:writes'])->prefix('admin')->name('admin.')->group(function () {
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

    // Teachers. Same pattern as students; "create" before "{teacher}" routes.
    Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::patch('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::patch('teachers/{teacher}/deactivate', [TeacherController::class, 'deactivate'])->name('teachers.deactivate');
    Route::patch('teachers/{teacher}/reactivate', [TeacherController::class, 'reactivate'])->name('teachers.reactivate');
    Route::patch('teachers/{teacher}/password', [TeacherController::class, 'resetPassword'])->name('teachers.password.update');

    // Guardians. Same pattern as students, plus linking/unlinking students.
    Route::get('guardians', [GuardianController::class, 'index'])->name('guardians.index');
    Route::get('guardians/create', [GuardianController::class, 'create'])->name('guardians.create');
    Route::post('guardians', [GuardianController::class, 'store'])->name('guardians.store');
    Route::get('guardians/{guardian}/edit', [GuardianController::class, 'edit'])->name('guardians.edit');
    Route::patch('guardians/{guardian}', [GuardianController::class, 'update'])->name('guardians.update');
    Route::patch('guardians/{guardian}/deactivate', [GuardianController::class, 'deactivate'])->name('guardians.deactivate');
    Route::patch('guardians/{guardian}/reactivate', [GuardianController::class, 'reactivate'])->name('guardians.reactivate');
    Route::patch('guardians/{guardian}/password', [GuardianController::class, 'resetPassword'])->name('guardians.password.update');
    Route::post('guardians/{guardian}/students', [GuardianController::class, 'linkStudent'])->name('guardians.students.store');
    Route::delete('guardians/{guardian}/students/{student}', [GuardianController::class, 'unlinkStudent'])->name('guardians.students.destroy');

    // School years. "create" before "{schoolYear}" routes. No delete:
    // semesters restrict deletion, so a year is retired by unmarking
    // it current, never removed from history.
    Route::get('school-years', [SchoolYearController::class, 'index'])->name('school-years.index');
    Route::get('school-years/create', [SchoolYearController::class, 'create'])->name('school-years.create');
    Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
    Route::get('school-years/{schoolYear}/edit', [SchoolYearController::class, 'edit'])->name('school-years.edit');
    Route::patch('school-years/{schoolYear}', [SchoolYearController::class, 'update'])->name('school-years.update');

    // Semesters. Same pattern; "create" before "{semester}" routes.
    Route::get('semesters', [SemesterController::class, 'index'])->name('semesters.index');
    Route::get('semesters/create', [SemesterController::class, 'create'])->name('semesters.create');
    Route::post('semesters', [SemesterController::class, 'store'])->name('semesters.store');
    Route::get('semesters/{semester}/edit', [SemesterController::class, 'edit'])->name('semesters.edit');
    Route::patch('semesters/{semester}', [SemesterController::class, 'update'])->name('semesters.update');

    // Sections. Same pattern; "create" before "{section}" routes.
    Route::get('sections', [SectionController::class, 'index'])->name('sections.index');
    Route::get('sections/create', [SectionController::class, 'create'])->name('sections.create');
    Route::post('sections', [SectionController::class, 'store'])->name('sections.store');
    Route::get('sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
    Route::patch('sections/{section}', [SectionController::class, 'update'])->name('sections.update');

    // Subjects. Same pattern plus deactivate/reactivate via is_active.
    Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::get('subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
    Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::get('subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::patch('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::patch('subjects/{subject}/deactivate', [SubjectController::class, 'deactivate'])->name('subjects.deactivate');
    Route::patch('subjects/{subject}/reactivate', [SubjectController::class, 'reactivate'])->name('subjects.reactivate');

    // Class offerings: a subject taught to a section in a semester.
    // "create" before "{classOffering}" routes. No delete (history FKs
    // restrict it); optional grading-scheme/weight-profile links
    // override the subject/default resolution (Phase 2a).
    Route::get('class-offerings', [ClassOfferingController::class, 'index'])->name('class-offerings.index');
    Route::get('class-offerings/create', [ClassOfferingController::class, 'create'])->name('class-offerings.create');
    Route::post('class-offerings', [ClassOfferingController::class, 'store'])->name('class-offerings.store');
    Route::get('class-offerings/{classOffering}/edit', [ClassOfferingController::class, 'edit'])->name('class-offerings.edit');
    Route::patch('class-offerings/{classOffering}', [ClassOfferingController::class, 'update'])->name('class-offerings.update');
    Route::get('class-offerings/{classOffering}/status-rules', [ClassStatusRuleController::class, 'edit'])->name('class-offerings.status-rules.edit');
    Route::patch('class-offerings/{classOffering}/status-rules', [ClassStatusRuleController::class, 'update'])->name('class-offerings.status-rules.update');
    Route::get('class-periods', [ClassPeriodApprovalController::class, 'index'])->name('class-periods.index');
    Route::patch('class-periods/{classPeriod}/approve', [ClassPeriodApprovalController::class, 'approve'])->name('class-periods.approve');

    // Enrollments: a student in a section for a semester (status is
    // always 'enrolled' for now). "create" before "{enrollment}" routes.
    Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::get('enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
    Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::get('enrollments/{enrollment}/edit', [EnrollmentController::class, 'edit'])->name('enrollments.edit');
    Route::patch('enrollments/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollments.update');

    // Grading rule settings (Phase 2a). Same pattern as the master
    // data above; "create" before "{param}" routes. No delete actions:
    // the FKs restrict deletion while anything references these rows,
    // and rule records are kept for history (see docs/decisions.md).

    // Grading Rules landing: opens on the default scheme (Step C
    // navigation). Registered before the scheme routes for clarity;
    // the URIs do not overlap.
    Route::get('grading-rules', [GradingSchemeController::class, 'current'])->name('grading-rules');

    // Grading schemes: a named rule set (passing grade, decimal
    // places, and the single default scheme).
    Route::get('grading-schemes', [GradingSchemeController::class, 'index'])->name('grading-schemes.index');
    Route::get('grading-schemes/create', [GradingSchemeController::class, 'create'])->name('grading-schemes.create');
    Route::post('grading-schemes', [GradingSchemeController::class, 'store'])->name('grading-schemes.store');
    Route::get('grading-schemes/{gradingScheme}/edit', [GradingSchemeController::class, 'edit'])->name('grading-schemes.edit');
    Route::patch('grading-schemes/{gradingScheme}', [GradingSchemeController::class, 'update'])->name('grading-schemes.update');

    // Grading periods: nested (parent_id) periods within a scheme.
    Route::get('grading-periods', [GradingPeriodController::class, 'index'])->name('grading-periods.index');
    Route::get('grading-periods/create', [GradingPeriodController::class, 'create'])->name('grading-periods.create');
    Route::post('grading-periods', [GradingPeriodController::class, 'store'])->name('grading-periods.store');
    Route::get('grading-periods/{gradingPeriod}/edit', [GradingPeriodController::class, 'edit'])->name('grading-periods.edit');
    Route::patch('grading-periods/{gradingPeriod}', [GradingPeriodController::class, 'update'])->name('grading-periods.update');

    // Grade components: the weighted parts of a scheme (e.g. Written Work).
    Route::get('grade-components', [GradeComponentController::class, 'index'])->name('grade-components.index');
    Route::get('grade-components/create', [GradeComponentController::class, 'create'])->name('grade-components.create');
    Route::post('grade-components', [GradeComponentController::class, 'store'])->name('grade-components.store');
    Route::get('grade-components/{gradeComponent}/edit', [GradeComponentController::class, 'edit'])->name('grade-components.edit');
    Route::patch('grade-components/{gradeComponent}', [GradeComponentController::class, 'update'])->name('grade-components.update');

    // Weight profiles: per-scheme component weights totaling 100.
    Route::get('weight-profiles', [WeightProfileController::class, 'index'])->name('weight-profiles.index');
    Route::get('weight-profiles/create', [WeightProfileController::class, 'create'])->name('weight-profiles.create');
    Route::post('weight-profiles', [WeightProfileController::class, 'store'])->name('weight-profiles.store');
    Route::get('weight-profiles/{weightProfile}/edit', [WeightProfileController::class, 'edit'])->name('weight-profiles.edit');
    Route::patch('weight-profiles/{weightProfile}', [WeightProfileController::class, 'update'])->name('weight-profiles.update');
    // Copy a (possibly locked) profile into an editable one (decision 13).
    Route::post('weight-profiles/{weightProfile}/copy', [WeightProfileController::class, 'copy'])->name('weight-profiles.copy');

    // Grading rulebook screens (Step D5), one per scheme. Each has a
    // landing route that opens on the default scheme.
    // Grade scale: transmutation + descriptor rows and the scheme's
    // uses_transmutation switch, edited in place (no row deletes).
    Route::get('grade-scale', [GradeScaleController::class, 'landing'])->name('grade-scale');
    Route::get('grade-scale/{gradingScheme}', [GradeScaleController::class, 'edit'])->name('grade-scale.edit');
    Route::patch('grade-scale/{gradingScheme}', [GradeScaleController::class, 'update'])->name('grade-scale.update');

    // Status colors: the whole Green/Yellow/Red set per scheme.
    Route::get('status-colors', [StatusRuleController::class, 'landing'])->name('status-colors');
    Route::get('status-colors/{gradingScheme}', [StatusRuleController::class, 'edit'])->name('status-colors.edit');
    Route::patch('status-colors/{gradingScheme}', [StatusRuleController::class, 'update'])->name('status-colors.update');

    // Interventions: global types (create/edit/deactivate) plus
    // per-color suggestions scoped to the scheme screen.
    Route::get('interventions', [InterventionController::class, 'landing'])->name('interventions');
    Route::post('interventions', [InterventionController::class, 'store'])->name('interventions.store');
    Route::get('interventions/{gradingScheme}', [InterventionController::class, 'edit'])->name('interventions.edit');
    Route::patch('interventions/{gradingScheme}', [InterventionController::class, 'updateSuggestions'])->name('interventions.update');
    Route::patch('interventions/types/{interventionType}', [InterventionController::class, 'updateType'])->name('interventions.types.update');

    // Read-only: audit entries are never edited or deleted.
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

    // Notification management: no create or delete routes.
    Route::get('message-templates', [MessageTemplateController::class, 'index'])->name('message-templates.index');
    Route::get('message-templates/{messageTemplate}/edit', [MessageTemplateController::class, 'edit'])->name('message-templates.edit');
    Route::patch('message-templates/{messageTemplate}', [MessageTemplateController::class, 'update'])->name('message-templates.update');
    Route::post('message-templates/{messageTemplate}/preview', [MessageTemplateController::class, 'preview'])->name('message-templates.preview');
    Route::get('notification-deliveries', [NotificationDeliveryController::class, 'index'])->name('notification-deliveries.index');
    Route::post('notification-deliveries/{notificationDelivery}/retry', [NotificationDeliveryController::class, 'retry'])->name('notification-deliveries.retry');
});

Route::middleware(['auth', 'role:teacher', 'throttle:writes'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', SubjectLoadController::class)->name('home');

    Route::get('classes/{classOffering}/attendance', [AttendanceController::class, 'show'])->name('attendance.show');
    Route::post('classes/{classOffering}/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('classes/{classOffering}/attendance/summary', [AttendanceController::class, 'summary'])->name('attendance.summary');

    Route::get('classes/{classOffering}/terms/{gradingPeriod}', [WorksheetController::class, 'show'])->name('worksheet.show');
    Route::get('classes/{classOffering}/summary', ClassSummaryController::class)->name('class-summary');
    Route::post('classes/{classOffering}/terms/{gradingPeriod}/columns', [WorksheetController::class, 'storeColumn'])->name('worksheet.columns.store');
    Route::patch('classes/{classOffering}/terms/{gradingPeriod}/columns/{assessmentItem}', [WorksheetController::class, 'updateColumn'])->name('worksheet.columns.update');
    Route::delete('classes/{classOffering}/terms/{gradingPeriod}/columns/{assessmentItem}', [WorksheetController::class, 'destroyColumn'])->name('worksheet.columns.destroy');

    Route::post('classes/{classOffering}/terms/{gradingPeriod}/scores', [ScoreController::class, 'store'])->name('worksheet.scores.store');
    Route::post('classes/{classOffering}/terms/{gradingPeriod}/post', PeriodPostController::class)->name('worksheet.post');
    Route::post('classes/{classOffering}/terms/{gradingPeriod}/interventions', [StudentInterventionController::class, 'store'])->name('worksheet.interventions.store');
});

Route::middleware(['auth', 'role:student', 'throttle:writes'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', StudentPortalController::class)->name('home');
});

Route::middleware(['auth', 'role:guardian', 'throttle:writes'])->prefix('guardian')->name('guardian.')->group(function () {
    Route::get('/', GuardianPortalController::class)->name('home');
});

// Every signed-in role has its own inbox, so there is no role middleware here.
Route::middleware(['auth', 'throttle:writes'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('read-all', [NotificationController::class, 'readAll'])->name('read-all');
    Route::patch('{userNotification}/read', [NotificationController::class, 'read'])->name('read');
});

require __DIR__.'/settings.php';
