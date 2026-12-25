import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/sections';
import type { SectionSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    sections: Paginated<SectionSummary>;
    filters: { search: string | null };
};

export default function Index({ sections, filters }: PageProps) {
    return (
        <>
            <Head title="Sections" />

            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Sections"
                        description="Class sections and their advisers. Sections are never deleted."
                    />
                    <Button asChild>
                        <Link href={create()}>New section</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by code, year level, strand or adviser…"
                />

                {sections.total === 0 ? (
                    <p className="empty-state">
                        {filters.search
                            ? `No sections match “${filters.search}”.`
                            : 'No sections yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Year level</th>
                                        <th>Strand</th>
                                        <th>Adviser</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {sections.data.map((section) => (
                                        <tr key={section.id}>
                                            <td>{section.code}</td>
                                            <td>{section.year_level ?? '—'}</td>
                                            <td>{section.strand ?? '—'}</td>
                                            <td>
                                                {section.adviser?.full_name ??
                                                    '—'}
                                            </td>
                                            <td className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(section)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={sections} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Sections',
            href: index(),
        },
    ],
};
