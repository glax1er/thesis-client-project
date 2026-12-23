import { Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import type { InboxNotification } from '@/types/notification';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    notifications: Paginated<InboxNotification>;
    readAllUrl: string;
};

export default function Notifications({
    notifications,
    readAllUrl,
}: PageProps) {
    const { unread_notifications } = usePage().props;

    return (
        <>
            <Head title="Notifications" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Notifications"
                        description={`${unread_notifications} unread`}
                    />
                    <Button
                        variant="outline"
                        disabled={unread_notifications === 0}
                        onClick={() =>
                            router.post(
                                readAllUrl,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Mark all read
                    </Button>
                </div>

                {notifications.total === 0 ? (
                    <p className="rounded-lg border border-dashed p-5 text-sm text-muted-foreground">
                        You have no notifications yet.
                    </p>
                ) : (
                    <>
                        <ul className="divide-y rounded-lg border">
                            {notifications.data.map((notification) => (
                                <li
                                    key={notification.id}
                                    className="flex flex-wrap items-start justify-between gap-3 p-4"
                                >
                                    <div className="space-y-1">
                                        <p className="font-medium">
                                            {notification.title}
                                        </p>
                                        <p className="text-sm">
                                            {notification.body}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {notification.is_read
                                                ? 'Read'
                                                : 'Unread'}{' '}
                                            · {notification.created_relative}
                                        </p>
                                    </div>
                                    {!notification.is_read && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.patch(
                                                    notification.read_url,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Mark read
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>

                        <PaginationLinks paginated={notifications} />
                    </>
                )}
            </div>
        </>
    );
}
