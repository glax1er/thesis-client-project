import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/enrollments';
import type { EnrollmentSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    enrollments: Paginated<EnrollmentSummary>;
    filters: { search: string | null };
};

export default function Index({ enrollments, filters }: PageProps) {
    return (
        <>
            <Head title="Enrollments" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Enrollments"
                        description="Which student belongs to which section for a semester. A student has one enrollment per semester."
                    />
                    <Button asChild>
                        <Link href={create()}>New enrollment</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by student no., name, section or semester…"
                />

                {enrollments.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No enrollments match “${filters.search}”.`
                            : 'No enrollments yet. Enroll the first student to get started.'}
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
                                            Student
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Section
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Semester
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
                                    {enrollments.data.map((enrollment) => (
                                        <tr
                                            key={enrollment.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {enrollment.student.student_no}
                                            </td>
                                            <td className="px-4 py-2">
                                                {enrollment.student.first_name}{' '}
                                                {enrollment.student.last_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {enrollment.section.code}
                                            </td>
                                            <td className="px-4 py-2">
                                                {enrollment.semester.name} (
                                                {
                                                    enrollment.semester
                                                        .school_year_name
                                                }
                                                )
                                            </td>
                                            <td className="px-4 py-2 capitalize">
                                                {enrollment.status}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={edit(enrollment)}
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

                        <PaginationLinks paginated={enrollments} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Enrollments',
            href: index(),
        },
    ],
};
