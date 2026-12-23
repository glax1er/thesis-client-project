<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Pagination\LengthAwarePaginator;

class InboxService
{
    public const PER_PAGE = 15;

    public function paginate(User $user): LengthAwarePaginator
    {
        return $user->userNotifications()
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (UserNotification $notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'created_relative' => $notification->created_at?->diffForHumans(),
                'is_read' => $notification->read_at !== null,
                'read_url' => route('notifications.read', $notification, false),
            ]);
    }

    public function unreadCount(User $user): int
    {
        return $user->userNotifications()->whereNull('read_at')->count();
    }

    public function markRead(UserNotification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllRead(User $user): void
    {
        $user->userNotifications()->whereNull('read_at')->update(['read_at' => now()]);
    }
}
