import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/grading-schemes';
import type { GradingSchemeSummary } from '@/types/grading';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    gradingSchemes: Paginated<GradingSchemeSummary>;
    filters: { search: string | null };
};

export default function Index({ gradingSchemes, filters }: PageProps) {
    return (
        <>
            <Head title="Grading Schemes" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Grading Schemes"
                        description="The rule sets classes can follow: passing grade and decimal places. One scheme is the default for classes without their own."
                    />
                    <Button asChild>
                        <Link href={create()}>New grading scheme</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by name…"
                />

                {gradingSchemes.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No grading schemes match “${filters.search}”.`
                            : 'No grading schemes yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Name
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Passing grade
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Decimal places
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Default
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {gradingSchemes.data.map((scheme) => (
                                        <tr
                                            key={scheme.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {scheme.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {scheme.passing_grade}
                                            </td>
                                            <td className="px-4 py-2">
                                                {scheme.decimal_places}
                                            </td>
                                            <td className="px-4 py-2">
                                                {scheme.is_default ? (
                                                    <Badge>Default</Badge>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(scheme)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={gradingSchemes} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Grading Schemes',
            href: index(),
        },
    ],
};
