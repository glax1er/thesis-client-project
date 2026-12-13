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

            <div className="space-y-6 p-4">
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
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No semesters match “${filters.search}”.`
                            : 'No semesters yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Semester
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            School year
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Dates
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {semesters.data.map((semester) => (
                                        <tr
                                            key={semester.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {semester.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {semester.school_year.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {semester.start_date &&
                                                semester.end_date
                                                    ? `${semester.start_date} – ${semester.end_date}`
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {semester.is_current ? (
                                                    <Badge>Current</Badge>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Not current
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="px-4 py-2 text-right">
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
