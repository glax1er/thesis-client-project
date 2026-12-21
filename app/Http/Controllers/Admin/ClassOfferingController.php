<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Concerns\ListSearch;
use App\Concerns\MasterDataOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassOfferingRequest;
use App\Http\Requests\Admin\UpdateClassOfferingRequest;
use App\Models\ClassOffering;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassOfferingController extends Controller
{
    use GradingOptions, ListSearch, MasterDataOptions;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ClassOffering::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $classOfferings = ClassOffering::query()
            ->select(['id', 'semester_id', 'section_id', 'subject_id', 'teacher_id', 'room', 'grading_scheme_id', 'weight_profile_id'])
            ->with([
                'semester.schoolYear:id,name',
                'section:id,code',
                'subject:id,code,title',
                'teacher:id,full_name',
            ])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('room', 'like', $pattern)
                        ->orWhereHas('subject', fn (Builder $subject) => $subject
                            ->where('code', 'like', $pattern)
                            ->orWhere('title', 'like', $pattern))
                        ->orWhereHas('section', fn (Builder $section) => $section->where('code', 'like', $pattern))
                        ->orWhereHas('teacher', fn (Builder $teacher) => $teacher->where('full_name', 'like', $pattern))
                        ->orWhereHas('semester', fn (Builder $semester) => $semester
                            ->where('name', 'like', $pattern)
                            ->orWhereHas('schoolYear', fn (Builder $year) => $year->where('name', 'like', $pattern)));
                });
            })
            ->orderByDesc('semester_id')
            ->orderBy('section_id')
            ->orderBy('subject_id')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (ClassOffering $offering) => [
                'id' => $offering->id,
                'semester_id' => $offering->semester_id,
                'section_id' => $offering->section_id,
                'subject_id' => $offering->subject_id,
                'teacher_id' => $offering->teacher_id,
                'room' => $offering->room,
                'grading_scheme_id' => $offering->grading_scheme_id,
                'weight_profile_id' => $offering->weight_profile_id,
                'semester' => [
                    'id' => $offering->semester->id,
                    'name' => $offering->semester->name,
                    'school_year_name' => $offering->semester->schoolYear->name,
                ],
                'section' => [
                    'id' => $offering->section->id,
                    'code' => $offering->section->code,
                ],
                'subject' => [
                    'id' => $offering->subject->id,
                    'code' => $offering->subject->code,
                    'title' => $offering->subject->title,
                ],
                'teacher' => $offering->teacher ? [
                    'id' => $offering->teacher->id,
                    'full_name' => $offering->teacher->full_name,
                ] : null,
            ]);

        return Inertia::render('admin/class-offerings/index', [
            'classOfferings' => $classOfferings,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', ClassOffering::class);

        return Inertia::render('admin/class-offerings/create', [
            'semesters' => $this->semesterOptions(),
            'sections' => $this->sectionOptions(),
            'subjects' => $this->subjectOptions(),
            'teachers' => $this->teacherOptions(),
            'gradingSchemes' => $this->gradingSchemeOptions(),
            'weightProfiles' => $this->weightProfileOptions(),
        ]);
    }

    public function store(StoreClassOfferingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['teacher_id'] = $data['teacher_id'] ?? null;
        $data['grading_scheme_id'] = $data['grading_scheme_id'] ?? null;
        $data['weight_profile_id'] = $data['weight_profile_id'] ?? null;

        ClassOffering::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class offering created.')]);

        return to_route('admin.class-offerings.index');
    }

    public function edit(ClassOffering $classOffering): Response
    {
        Gate::authorize('update', $classOffering);

        $classOffering->load([
            'semester.schoolYear:id,name',
            'section:id,code',
            'subject:id,code,title',
            'teacher:id,full_name',
        ]);

        return Inertia::render('admin/class-offerings/edit', [
            'classOffering' => [
                'id' => $classOffering->id,
                'semester_id' => $classOffering->semester_id,
                'section_id' => $classOffering->section_id,
                'subject_id' => $classOffering->subject_id,
                'teacher_id' => $classOffering->teacher_id,
                'room' => $classOffering->room,
                'grading_scheme_id' => $classOffering->grading_scheme_id,
                'weight_profile_id' => $classOffering->weight_profile_id,
                'semester' => [
                    'id' => $classOffering->semester->id,
                    'name' => $classOffering->semester->name,
                    'school_year_name' => $classOffering->semester->schoolYear->name,
                ],
                'section' => [
                    'id' => $classOffering->section->id,
                    'code' => $classOffering->section->code,
                ],
                'subject' => [
                    'id' => $classOffering->subject->id,
                    'code' => $classOffering->subject->code,
                    'title' => $classOffering->subject->title,
                ],
                'teacher' => $classOffering->teacher ? [
                    'id' => $classOffering->teacher->id,
                    'full_name' => $classOffering->teacher->full_name,
                ] : null,
            ],
            'statusRulesUrl' => route('admin.class-offerings.status-rules.edit', $classOffering, false),
            'semesters' => $this->semesterOptions(),
            'sections' => $this->sectionOptions(),
            // Keep the current subject selectable even if it was deactivated.
            'subjects' => $this->subjectOptions($classOffering->subject_id),
            'teachers' => $this->teacherOptions(),
            'gradingSchemes' => $this->gradingSchemeOptions(),
            'weightProfiles' => $this->weightProfileOptions(),
        ]);
    }

    public function update(UpdateClassOfferingRequest $request, ClassOffering $classOffering): RedirectResponse
    {
        $data = $request->validated();
        $data['teacher_id'] = $data['teacher_id'] ?? null;
        $data['grading_scheme_id'] = $data['grading_scheme_id'] ?? null;
        $data['weight_profile_id'] = $data['weight_profile_id'] ?? null;

        $classOffering->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class offering updated.')]);

        return to_route('admin.class-offerings.index');
    }
}
