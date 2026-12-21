<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassOffering;
use App\Services\Grading\ClassFinalGradeService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ClassSummaryController extends Controller
{
    public function __invoke(ClassOffering $classOffering, ClassFinalGradeService $service): Response
    {
        Gate::authorize('teach', $classOffering);
        $classOffering->load(['subject', 'section', 'semester.schoolYear']);

        try {
            $summary = $service->summarize($classOffering);
        } catch (RuntimeException) {
            abort(404);
        }

        return Inertia::render('teacher/class-summary', [
            'header' => [
                'subject' => $classOffering->subject->code.' · '.$classOffering->subject->title,
                'section' => $classOffering->section->code,
                'semester' => $classOffering->semester->schoolYear->name.' · '.$classOffering->semester->name,
            ],
            ...$summary,
        ]);
    }
}
