import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/subjects';
import type { SubjectSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    subjects: Paginated<SubjectSummary>;
    filters: { search: string | null };
};

export default function Index({ subjects, filters }: PageProps) {
    return (
        <>
            <Head title="Subjects" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Subjects"
                        description="Subjects that can be offered in classes. Deactivate instead of deleting to keep history intact."
                    />
                    <Button asChild>
                        <Link href={create()}>New subject</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by code or title…"
                />

                {subjects.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No subjects match “${filters.search}”.`
                            : 'No subjects yet. Create the first one to get started.'}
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
                                            Title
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
                                    {subjects.data.map((subject) => (
                                        <tr
                                            key={subject.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {subject.code}
                                            </td>
                                            <td className="px-4 py-2">
                                                {subject.title}
                                            </td>
                                            <td className="px-4 py-2">
                                                {subject.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(subject)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={subjects} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Subjects',
            href: index(),
        },
    ],
};
