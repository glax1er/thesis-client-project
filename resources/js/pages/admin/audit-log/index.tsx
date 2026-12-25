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

            <div className="page">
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
                                className="form-select"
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
                    <p className="empty-state">No entries to show.</p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        {[
                                            'When',
                                            'Who',
                                            'Action',
                                            'Record',
                                            'Changes',
                                        ].map((heading) => (
                                            <th key={heading}>{heading}</th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {logs.data.map((log) => (
                                        <tr key={log.id} className="align-top">
                                            <td className="whitespace-nowrap">
                                                {log.at
                                                    ? new Date(
                                                          log.at,
                                                      ).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td>{log.user}</td>
                                            <td>{log.event}</td>
                                            <td>{log.record}</td>
                                            <td>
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
