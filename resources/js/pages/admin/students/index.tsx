import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/students';
import type { Paginated } from '@/types/pagination';
import type { StudentSummary } from '@/types/student';

type PageProps = {
    students: Paginated<StudentSummary>;
    filters: { search: string | null };
};

export default function Index({ students, filters }: PageProps) {
    return (
        <>
            <Head title="Students" />

            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Students"
                        description="Student accounts and profiles. Deactivate instead of deleting to keep history intact."
                    />
                    <Button asChild>
                        <Link href={create()}>New student</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by student no. or name…"
                />

                {students.total === 0 ? (
                    <p className="empty-state">
                        {filters.search
                            ? `No students match “${filters.search}”.`
                            : 'No students yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Student no.</th>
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
                                    {students.data.map((student) => (
                                        <tr key={student.id}>
                                            <td>{student.student_no}</td>
                                            <td>
                                                {student.first_name}{' '}
                                                {student.last_name}
                                            </td>
                                            <td>{student.user.username}</td>
                                            <td>{student.contact_no ?? '—'}</td>
                                            <td>
                                                <StatusBadge
                                                    active={student.is_active}
                                                />
                                            </td>
                                            <td className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(student)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={students} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Students',
            href: index(),
        },
    ],
};
