<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notifications\MarkNotificationReadRequest;
use App\Models\UserNotification;
use App\Services\Notifications\InboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, InboxService $inbox): Response
    {
        return Inertia::render('notifications/index', [
            'notifications' => $inbox->paginate($request->user()),
            'readAllUrl' => route('notifications.read-all', absolute: false),
        ]);
    }

    public function read(UserNotification $userNotification, MarkNotificationReadRequest $request, InboxService $inbox): RedirectResponse
    {
        $inbox->markRead($userNotification);

        return back();
    }

    public function readAll(Request $request, InboxService $inbox): RedirectResponse
    {
        $inbox->markAllRead($request->user());

        return back();
    }
}
