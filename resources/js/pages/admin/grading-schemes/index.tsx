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

            <div className="page">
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
                    <p className="empty-state">
                        {filters.search
                            ? `No grading schemes match “${filters.search}”.`
                            : 'No grading schemes yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Passing grade</th>
                                        <th>Decimal places</th>
                                        <th>Default</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {gradingSchemes.data.map((scheme) => (
                                        <tr key={scheme.id}>
                                            <td>{scheme.name}</td>
                                            <td>{scheme.passing_grade}</td>
                                            <td>{scheme.decimal_places}</td>
                                            <td>
                                                {scheme.is_default ? (
                                                    <Badge>Default</Badge>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="text-right">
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
