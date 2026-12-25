import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/semesters';
import type { SemesterSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    semesters: Paginated<SemesterSummary>;
    filters: { search: string | null };
};

export default function Index({ semesters, filters }: PageProps) {
    return (
        <>
            <Head title="Semesters" />

            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Semesters"
                        description="Semesters within each school year. One per school year is marked current; semesters are never deleted."
                    />
                    <Button asChild>
                        <Link href={create()}>New semester</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by semester or school year…"
                />

                {semesters.total === 0 ? (
                    <p className="empty-state">
                        {filters.search
                            ? `No semesters match “${filters.search}”.`
                            : 'No semesters yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Semester</th>
                                        <th>School year</th>
                                        <th>Dates</th>
                                        <th>Status</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {semesters.data.map((semester) => (
                                        <tr key={semester.id}>
                                            <td>{semester.name}</td>
                                            <td>{semester.school_year.name}</td>
                                            <td>
                                                {semester.start_date &&
                                                semester.end_date
                                                    ? `${semester.start_date} – ${semester.end_date}`
                                                    : '—'}
                                            </td>
                                            <td>
                                                {semester.is_current ? (
                                                    <Badge>Current</Badge>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Not current
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(semester)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={semesters} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Semesters',
            href: index(),
        },
    ],
};
