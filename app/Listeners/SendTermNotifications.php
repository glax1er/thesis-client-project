<?php

namespace App\Listeners;

use App\Events\TermSubmitted;
use App\Services\Notifications\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

class SendTermNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(TermSubmitted $event, NotificationService $notifications): void
    {
        try {
            $notifications->notifyTermPosted($event->classPeriod);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
