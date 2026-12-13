<?php

namespace App\Concerns;

use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;

/**
 * Dropdown option lists for the admin master-data forms. Each returns
 * only the fields the selects need, already mapped to plain arrays.
 */
trait MasterDataOptions
{
    /** @return array<int, array{id: int, name: string, school_year_name: string, is_current: bool}> */
    protected function semesterOptions(): array
    {
        return Semester::query()
            ->select(['id', 'school_year_id', 'name', 'is_current'])
            ->with(['schoolYear:id,name'])
            ->orderByDesc('school_year_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Semester $semester) => [
                'id' => $semester->id,
                'name' => $semester->name,
                'school_year_name' => $semester->schoolYear->name,
                'is_current' => $semester->is_current,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, code: string, year_level: string|null}> */
    protected function sectionOptions(): array
    {
        return Section::query()
            ->select(['id', 'code', 'year_level'])
            ->orderBy('code')
            ->get()
            ->map(fn (Section $section) => [
                'id' => $section->id,
                'code' => $section->code,
                'year_level' => $section->year_level,
            ])
            ->all();
    }

    /**
     * Active subjects, plus $includeInactiveId when given (so an offering
     * whose subject was later deactivated stays editable).
     *
     * @return array<int, array{id: int, code: string, title: string, is_active: bool}>
     */
    protected function subjectOptions(?int $includeInactiveId = null): array
    {
        return Subject::query()
            ->select(['id', 'code', 'title', 'is_active'])
            ->where(fn ($query) => $query
                ->where('is_active', true)
                ->when($includeInactiveId !== null, fn ($query) => $query->orWhereKey($includeInactiveId)))
            ->orderBy('code')
            ->get()
            ->map(fn (Subject $subject) => [
                'id' => $subject->id,
                'code' => $subject->code,
                'title' => $subject->title,
                'is_active' => $subject->is_active,
            ])
            ->all();
    }

    /** @return array<int, array{id: int, full_name: string, employee_no: string|null}> */
    protected function teacherOptions(): array
    {
        return Teacher::query()
            ->select(['id', 'full_name', 'employee_no'])
            ->orderBy('full_name')
            ->get()
            ->map(fn (Teacher $teacher) => [
                'id' => $teacher->id,
                'full_name' => $teacher->full_name,
                'employee_no' => $teacher->employee_no,
            ])
            ->all();
    }
}
