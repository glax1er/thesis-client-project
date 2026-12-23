<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewMessageTemplateRequest;
use App\Http\Requests\Admin\UpdateMessageTemplateRequest;
use App\Models\MessageTemplate;
use App\Services\Notifications\MessageTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MessageTemplateController extends Controller
{
    public function index(MessageTemplateService $templates): Response
    {
        Gate::authorize('viewAny', MessageTemplate::class);

        return Inertia::render('admin/message-templates/index', ['templates' => $templates->listing()]);
    }

    public function edit(MessageTemplate $messageTemplate, MessageTemplateService $templates): Response
    {
        Gate::authorize('update', $messageTemplate);

        return Inertia::render('admin/message-templates/edit', [
            'template' => $messageTemplate->only(['event', 'channel', 'title', 'body', 'is_active']),
            'placeholders' => $templates->placeholders($messageTemplate->event),
            'preview' => $templates->preview($messageTemplate->title, $messageTemplate->body),
            'updateUrl' => route('admin.message-templates.update', $messageTemplate, false),
            'previewUrl' => route('admin.message-templates.preview', $messageTemplate, false),
            'indexUrl' => route('admin.message-templates.index', absolute: false),
        ]);
    }

    public function update(MessageTemplate $messageTemplate, UpdateMessageTemplateRequest $request, MessageTemplateService $templates): RedirectResponse
    {
        $templates->update($messageTemplate, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template updated.')]);

        return back();
    }

    public function preview(MessageTemplate $messageTemplate, PreviewMessageTemplateRequest $request, MessageTemplateService $templates): JsonResponse
    {
        return response()->json($templates->preview($request->validated('title'), $request->validated('body')));
    }
}
