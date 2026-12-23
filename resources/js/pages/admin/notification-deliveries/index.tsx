import { Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

type Delivery = {
    id: number;
    recipient: string;
    channel: string;
    status: string;
    attempts: number;
    destination: string | null;
    last_error: string | null;
    sent_at: string | null;
    retry_url: string | null;
};

type PageProps = {
    deliveries: Paginated<Delivery>;
    filters: { status: string | null; channel: string | null };
    statuses: string[];
    channels: string[];
    indexUrl: string;
};

const headings = [
    'Recipient',
    'Channel',
    'Status',
    'Attempts',
    'Phone',
    'Last error',
    'Sent',
];

export default function Index({
    deliveries,
    filters,
    statuses,
    channels,
    indexUrl,
}: PageProps) {
    const { errors } = usePage().props;

    const filter = (name: 'status' | 'channel', value: string) =>
        router.get(
            indexUrl,
            Object.fromEntries(
                Object.entries({ ...filters, [name]: value }).filter(
                    (entry): entry is [string, string] => Boolean(entry[1]),
                ),
            ),
            { preserveScroll: true },
        );

    return (
        <>
            <Head title="Delivery log" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Delivery log"
                    description="Every in-app and SMS delivery. Only failed SMS can be retried."
                />

                <div className="flex flex-wrap gap-3">
                    {(
                        [
                            ['status', 'Status', statuses],
                            ['channel', 'Channel', channels],
                        ] as const
                    ).map(([name, label, options]) => (
                        <label
                            key={name}
                            className="grid gap-1 text-sm font-medium"
                        >
                            {label}
                            <select
                                value={filters[name] ?? ''}
                                onChange={(event) =>
                                    filter(name, event.target.value)
                                }
                                className="h-9 rounded-md border border-input bg-background px-3"
                            >
                                <option value="">All</option>
                                {options.map((option) => (
                                    <option key={option} value={option}>
                                        {option}
                                    </option>
                                ))}
                            </select>
                        </label>
                    ))}
                </div>

                {errors.delivery && (
                    <p role="alert" className="text-sm text-destructive">
                        {errors.delivery}
                    </p>
                )}

                {deliveries.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No deliveries to show.
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        {headings.map((heading) => (
                                            <th
                                                key={heading}
                                                className="px-4 py-2 font-medium"
                                            >
                                                {heading}
                                            </th>
                                        ))}
                                        <th className="px-4 py-2">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {deliveries.data.map((delivery) => (
                                        <tr
                                            key={delivery.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {delivery.recipient}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.channel}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.status}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.attempts}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.destination ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.last_error ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {delivery.sent_at
                                                    ? new Date(
                                                          delivery.sent_at,
                                                      ).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                {delivery.retry_url && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(
                                                                delivery.retry_url!,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Retry
                                                    </Button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={deliveries} />
                    </>
                )}
            </div>
        </>
    );
}
