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

            <div className="page">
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
                    <p className="empty-state">
                        {filters.search
                            ? `No enrollments match “${filters.search}”.`
                            : 'No enrollments yet. Enroll the first student to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Student no.</th>
                                        <th>Student</th>
                                        <th>Section</th>
                                        <th>Semester</th>
                                        <th>Status</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {enrollments.data.map((enrollment) => (
                                        <tr key={enrollment.id}>
                                            <td>
                                                {enrollment.student.student_no}
                                            </td>
                                            <td>
                                                {enrollment.student.first_name}{' '}
                                                {enrollment.student.last_name}
                                            </td>
                                            <td>{enrollment.section.code}</td>
                                            <td>
                                                {enrollment.semester.name} (
                                                {
                                                    enrollment.semester
                                                        .school_year_name
                                                }
                                                )
                                            </td>
                                            <td className="capitalize">
                                                {enrollment.status}
                                            </td>
                                            <td className="text-right">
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
