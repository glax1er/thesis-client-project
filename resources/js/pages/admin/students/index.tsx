import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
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

            <div className="space-y-6 p-4">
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
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No students match “${filters.search}”.`
                            : 'No students yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Student no.
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Name
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Username
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Contact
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
                                    {students.data.map((student) => (
                                        <tr
                                            key={student.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {student.student_no}
                                            </td>
                                            <td className="px-4 py-2">
                                                {student.first_name}{' '}
                                                {student.last_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {student.user.username}
                                            </td>
                                            <td className="px-4 py-2">
                                                {student.contact_no ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {student.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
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
