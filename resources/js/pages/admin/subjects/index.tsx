import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import StatusBadge from '@/components/status-badge';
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

            <div className="page">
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
                    <p className="empty-state">
                        {filters.search
                            ? `No subjects match “${filters.search}”.`
                            : 'No subjects yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Title</th>
                                        <th>Status</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {subjects.data.map((subject) => (
                                        <tr key={subject.id}>
                                            <td>{subject.code}</td>
                                            <td>{subject.title}</td>
                                            <td>
                                                <StatusBadge
                                                    active={subject.is_active}
                                                />
                                            </td>
                                            <td className="text-right">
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
