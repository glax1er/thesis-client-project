import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/grade-components';
import type { GradeComponentSummary } from '@/types/grading';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    gradeComponents: Paginated<GradeComponentSummary>;
    filters: { search: string | null };
};

export default function Index({ gradeComponents, filters }: PageProps) {
    return (
        <>
            <Head title="Grade Components" />

            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Grade Components"
                        description="The weighted parts of a grading scheme (e.g. Written Work, Performance Tasks). Weight profiles give each one a percentage."
                    />
                    <Button asChild>
                        <Link href={create()}>New grade component</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by code, name or scheme…"
                />

                {gradeComponents.total === 0 ? (
                    <p className="empty-state">
                        {filters.search
                            ? `No grade components match “${filters.search}”.`
                            : 'No grade components yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Scheme</th>
                                        <th>Sequence</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {gradeComponents.data.map((component) => (
                                        <tr key={component.id}>
                                            <td>{component.code}</td>
                                            <td>{component.name}</td>
                                            <td>{component.scheme_name}</td>
                                            <td>{component.sequence}</td>
                                            <td className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={edit(component)}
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

                        <PaginationLinks paginated={gradeComponents} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Grade Components',
            href: index(),
        },
    ],
};
