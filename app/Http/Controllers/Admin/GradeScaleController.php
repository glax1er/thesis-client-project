<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\GradingOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGradeScaleRequest;
use App\Models\GradeScaleRow;
use App\Models\GradingScheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GradeScaleController extends Controller
{
    use GradingOptions;

    /** Landing: opens on the default scheme (Step C/D navigation). */
    public function landing(): RedirectResponse
    {
        Gate::authorize('viewAny', GradingScheme::class);

        $scheme = GradingScheme::defaultOrFirst();

        return $scheme
            ? to_route('admin.grade-scale.edit', $scheme)
            : to_route('admin.grading-schemes.create');
    }

    public function edit(GradingScheme $gradingScheme): Response
    {
        Gate::authorize('update', $gradingScheme);

        $gradingScheme->load([
            'transmutationRows' => fn ($query) => $query->orderBy('min_score'),
            'descriptorRows' => fn ($query) => $query->orderBy('min_score'),
        ]);

        return Inertia::render('admin/grade-scale/edit', [
            'scheme' => [
                'id' => $gradingScheme->id,
                'name' => $gradingScheme->name,
                'uses_transmutation' => $gradingScheme->uses_transmutation,
                'is_default' => $gradingScheme->is_default,
                'passing_grade' => $gradingScheme->passing_grade,
            ],
            'transmutationRows' => $gradingScheme->transmutationRows->map(fn (GradeScaleRow $row) => [
                'id' => $row->id,
                'min_score' => $row->min_score,
                'numeric_equivalent' => $row->numeric_equivalent,
            ])->all(),
            'descriptorRows' => $gradingScheme->descriptorRows->map(fn (GradeScaleRow $row) => [
                'id' => $row->id,
                'min_score' => $row->min_score,
                'descriptive_equivalent' => $row->descriptive_equivalent,
            ])->all(),
            'schemes' => $this->gradingSchemeOptions(),
        ]);
    }

    public function update(UpdateGradeScaleRequest $request, GradingScheme $gradingScheme): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $gradingScheme) {
            $gradingScheme->update([
                'uses_transmutation' => filter_var($data['uses_transmutation'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);

            $this->saveRows($gradingScheme, $data['transmutation_rows'] ?? [], GradeScaleRow::TYPE_TRANSMUTATION, 'numeric_equivalent');
            $this->saveRows($gradingScheme, $data['descriptor_rows'] ?? [], GradeScaleRow::TYPE_DESCRIPTOR, 'descriptive_equivalent');
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Grade scale updated.')]);

        return to_route('admin.grade-scale.edit', $gradingScheme);
    }

    /**
     * Rows are edited in place; a row with an id updates that row, a
     * row without creates one, and a fully blank row (the form's
     * "add" line) is ignored. Rows not submitted are left alone —
     * nothing is ever deleted here (decision 10).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function saveRows(GradingScheme $scheme, array $rows, string $type, string $valueField): void
    {
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $minScore = $row['min_score'] ?? null;
            $value = $row[$valueField] ?? null;

            if ($id === null && $minScore === null && $value === null) {
                continue;
            }

            $attributes = [
                'grading_scheme_id' => $scheme->id,
                'type' => $type,
                'min_score' => $minScore,
                $valueField => $value,
            ];

            if ($id !== null) {
                GradeScaleRow::query()
                    ->whereKey($id)
                    ->where('grading_scheme_id', $scheme->id)
                    ->where('type', $type)
                    ->first()
                    ?->update($attributes);
            } else {
                $attributes[$valueField === 'numeric_equivalent' ? 'descriptive_equivalent' : 'numeric_equivalent'] = null;
                GradeScaleRow::create($attributes);
            }
        }
    }
}
