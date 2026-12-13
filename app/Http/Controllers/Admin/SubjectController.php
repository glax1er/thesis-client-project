<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\ListSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Requests\Admin\UpdateSubjectRequest;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    use ListSearch;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Subject::class);

        $search = $this->listSearch($request);
        $pattern = $search !== null ? $this->likePattern($search) : null;

        $subjects = Subject::query()
            ->select(['id', 'code', 'title', 'is_active'])
            ->when($pattern !== null, function (Builder $query) use ($pattern) {
                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('code', 'like', $pattern)
                        ->orWhere('title', 'like', $pattern);
                });
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString() // keeps ?search=... in the page links
            ->through(fn (Subject $subject) => [
                'id' => $subject->id,
                'code' => $subject->code,
                'title' => $subject->title,
                'is_active' => $subject->is_active,
            ]);

        return Inertia::render('admin/subjects/index', [
            'subjects' => $subjects,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Subject::class);

        return Inertia::render('admin/subjects/create');
    }

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = true;

        Subject::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject created.')]);

        return to_route('admin.subjects.index');
    }

    public function edit(Subject $subject): Response
    {
        Gate::authorize('update', $subject);

        return Inertia::render('admin/subjects/edit', [
            'subject' => [
                'id' => $subject->id,
                'code' => $subject->code,
                'title' => $subject->title,
                'is_active' => $subject->is_active,
            ],
        ]);
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject updated.')]);

        return to_route('admin.subjects.index');
    }

    /** Deactivate subjects instead of deleting them, so class history stays intact. */
    public function deactivate(Subject $subject): RedirectResponse
    {
        Gate::authorize('deactivate', $subject);

        $subject->update(['is_active' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject deactivated.')]);

        return to_route('admin.subjects.edit', $subject);
    }

    public function reactivate(Subject $subject): RedirectResponse
    {
        Gate::authorize('reactivate', $subject);

        $subject->update(['is_active' => true]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subject reactivated.')]);

        return to_route('admin.subjects.edit', $subject);
    }
}
