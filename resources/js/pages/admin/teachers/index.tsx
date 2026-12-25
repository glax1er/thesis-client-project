import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/teachers';
import type { Paginated } from '@/types/pagination';
import type { TeacherSummary } from '@/types/teacher';

type PageProps = {
    teachers: Paginated<TeacherSummary>;
    filters: { search: string | null };
};

export default function Index({ teachers, filters }: PageProps) {
    return (
        <>
            <Head title="Teachers" />

            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Teachers"
                        description="Faculty accounts and profiles. Deactivate instead of deleting to keep history intact."
                    />
                    <Button asChild>
                        <Link href={create()}>New teacher</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by employee no. or name…"
                />

                {teachers.total === 0 ? (
                    <p className="empty-state">
                        {filters.search
                            ? `No teachers match “${filters.search}”.`
                            : 'No teachers yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Employee no.</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {teachers.data.map((teacher) => (
                                        <tr key={teacher.id}>
                                            <td>
                                                {teacher.employee_no ?? '—'}
                                            </td>
                                            <td>{teacher.full_name}</td>
                                            <td>{teacher.user.username}</td>
                                            <td>{teacher.contact_no ?? '—'}</td>
                                            <td>
                                                <StatusBadge
                                                    active={teacher.is_active}
                                                />
                                            </td>
                                            <td className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(teacher)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={teachers} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Teachers',
            href: index(),
        },
    ],
};
