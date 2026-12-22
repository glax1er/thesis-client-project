<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\Teacher\AttendanceDateRequest;
use App\Http\Requests\Teacher\AttendanceMonthRequest;
use App\Models\ClassOffering;
use App\Services\Attendance\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function show(ClassOffering $classOffering, AttendanceDateRequest $request, AttendanceService $service): Response
    {
        $classOffering->load(['subject', 'section', 'semester.schoolYear']);
        $date = $request->attendanceDate();

        return Inertia::render('teacher/attendance', [
            'header' => [
                'subject' => $classOffering->subject->code.' · '.$classOffering->subject->title,
                'section' => $classOffering->section->code,
                'semester' => $classOffering->semester->schoolYear->name.' · '.$classOffering->semester->name,
            ],
            'date' => $date->toDateString(),
            'maxDate' => today()->toDateString(),
            'students' => $service->roster($classOffering, $date),
            'saveUrl' => route('teacher.attendance.store', ['classOffering' => $classOffering->id], false),
            'summaryUrl' => route('teacher.attendance.summary', ['classOffering' => $classOffering->id], false),
            'backUrl' => route('teacher.home', absolute: false),
        ]);
    }

    public function store(ClassOffering $classOffering, StoreAttendanceRequest $request, AttendanceService $service): RedirectResponse
    {
        $rows = collect($request->validated('rows'))
            ->map(fn (array $row) => [...$row, 'status' => $row['status'] ?? null])
            ->all();
        $service->record($classOffering, Carbon::parse($request->validated('date')), $rows, $request->user());

        return back()->with('success', 'Attendance saved.');
    }

    public function summary(ClassOffering $classOffering, AttendanceMonthRequest $request, AttendanceService $service): Response
    {
        Gate::authorize('teach', $classOffering);
        $classOffering->load(['subject', 'section', 'semester.schoolYear']);
        $month = $request->month();

        return Inertia::render('teacher/attendance-summary', [
            'header' => [
                'subject' => $classOffering->subject->code.' · '.$classOffering->subject->title,
                'section' => $classOffering->section->code,
                'semester' => $classOffering->semester->schoolYear->name.' · '.$classOffering->semester->name,
            ],
            'month' => $month,
            'students' => $service->monthSummary($classOffering, Carbon::createFromFormat('Y-m', $month)),
            'attendanceUrl' => route('teacher.attendance.show', ['classOffering' => $classOffering->id], false),
        ]);
    }
}
