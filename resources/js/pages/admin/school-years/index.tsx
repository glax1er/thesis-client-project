import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/school-years';
import type { SchoolYearSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    schoolYears: Paginated<SchoolYearSummary>;
    filters: { search: string | null };
};

export default function Index({ schoolYears, filters }: PageProps) {
    return (
        <>
            <Head title="School Years" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="School Years"
                        description="Academic years. One year at a time is marked current; years are never deleted."
                    />
                    <Button asChild>
                        <Link href={create()}>New school year</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by school year…"
                />

                {schoolYears.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No school years match “${filters.search}”.`
                            : 'No school years yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            School year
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
                                    {schoolYears.data.map((schoolYear) => (
                                        <tr
                                            key={schoolYear.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {schoolYear.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {schoolYear.is_current ? (
                                                    <Badge>Current</Badge>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Past / future
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={edit(schoolYear)}
                                                    >
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={schoolYears} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'School Years',
            href: index(),
        },
    ],
};
