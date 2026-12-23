import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import PaginationLinks from '@/components/pagination-links';
import type { Paginated } from '@/types/pagination';

type Entry = {
    id: number;
    at: string | null;
    user: string;
    event: string;
    record: string;
    changes: string[];
};

type PageProps = {
    logs: Paginated<Entry>;
    filters: { event: string | null; type: string | null };
    types: string[];
    indexUrl: string;
};

const events = ['created', 'updated', 'deleted', 'linked', 'unlinked'];

export default function Index({ logs, filters, types, indexUrl }: PageProps) {
    const filter = (name: 'event' | 'type', value: string) =>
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
            <Head title="Audit log" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Audit log"
                    description="Who changed what, and when. Entries cannot be edited."
                />

                <div className="flex flex-wrap gap-3">
                    {(
                        [
                            ['event', 'Action', events],
                            ['type', 'Record type', types],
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

                {logs.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No entries to show.
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        {[
                                            'When',
                                            'Who',
                                            'Action',
                                            'Record',
                                            'Changes',
                                        ].map((heading) => (
                                            <th
                                                key={heading}
                                                className="px-4 py-2 font-medium"
                                            >
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {logs.data.map((log) => (
                                        <tr
                                            key={log.id}
                                            className="border-t align-top"
                                        >
                                            <td className="px-4 py-2 whitespace-nowrap">
                                                {log.at
                                                    ? new Date(
                                                          log.at,
                                                      ).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {log.user}
                                            </td>
                                            <td className="px-4 py-2">
                                                {log.event}
                                            </td>
                                            <td className="px-4 py-2">
                                                {log.record}
                                            </td>
                                            <td className="px-4 py-2">
                                                <ul>
                                                    {log.changes.map(
                                                        (change) => (
                                                            <li
                                                                key={change}
                                                                className="break-all"
                                                            >
                                                                {change}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={logs} />
                    </>
                )}
            </div>
        </>
    );
}
