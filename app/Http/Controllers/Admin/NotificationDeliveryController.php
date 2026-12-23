<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterNotificationDeliveriesRequest;
use App\Http\Requests\Admin\RetryNotificationDeliveryRequest;
use App\Models\NotificationDelivery;
use App\Services\Notifications\DeliveryLogService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationDeliveryController extends Controller
{
    public function index(FilterNotificationDeliveriesRequest $request, DeliveryLogService $log): Response
    {
        return Inertia::render('admin/notification-deliveries/index', [
            'deliveries' => $log->paginate($request->validated()),
            'filters' => [
                'status' => $request->validated('status'),
                'channel' => $request->validated('channel'),
            ],
            'statuses' => array_column(NotificationDeliveryStatus::cases(), 'value'),
            'channels' => array_column(NotificationChannel::cases(), 'value'),
            'indexUrl' => route('admin.notification-deliveries.index', absolute: false),
        ]);
    }

    public function retry(NotificationDelivery $notificationDelivery, RetryNotificationDeliveryRequest $request, DeliveryLogService $log): RedirectResponse
    {
        $log->retry($notificationDelivery);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('SMS queued for retry.')]);

        return back();
    }
}
