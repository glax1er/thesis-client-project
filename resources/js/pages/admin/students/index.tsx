import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import Heading from '@/components/heading';
import { create, edit, index } from '@/routes/admin/students';
import type { StudentSummary } from '@/types/student';

export default function Index({ students }: { students: StudentSummary[] }) {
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

                {students.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No students yet. Create the first one to get started.
                    </p>
                ) : (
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
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {students.map((student) => (
                                    <tr key={student.id} className="border-t">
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
