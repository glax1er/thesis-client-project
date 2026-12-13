import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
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

            <div className="space-y-6 p-4">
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
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No teachers match “${filters.search}”.`
                            : 'No teachers yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Employee no.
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
                                    {teachers.data.map((teacher) => (
                                        <tr
                                            key={teacher.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {teacher.employee_no ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {teacher.full_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {teacher.user.username}
                                            </td>
                                            <td className="px-4 py-2">
                                                {teacher.contact_no ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {teacher.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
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
