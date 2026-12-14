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

            <div className="space-y-6 p-4">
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
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No sections match “${filters.search}”.`
                            : 'No sections yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Code
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Year level
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Strand
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Adviser
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {sections.data.map((section) => (
                                        <tr
                                            key={section.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {section.code}
                                            </td>
                                            <td className="px-4 py-2">
                                                {section.year_level ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {section.strand ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {section.adviser?.full_name ??
                                                    '—'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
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
