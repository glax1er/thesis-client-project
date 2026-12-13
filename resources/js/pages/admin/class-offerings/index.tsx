import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/class-offerings';
import type { ClassOfferingSummary } from '@/types/master-data';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    classOfferings: Paginated<ClassOfferingSummary>;
    filters: { search: string | null };
};

export default function Index({ classOfferings, filters }: PageProps) {
    return (
        <>
            <Head title="Class Offerings" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Class Offerings"
                        description="A subject taught to a section in a semester, with its teacher and room."
                    />
                    <Button asChild>
                        <Link href={create()}>New class offering</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by subject, section, teacher, semester or room…"
                />

                {classOfferings.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No class offerings match “${filters.search}”.`
                            : 'No class offerings yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Subject
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Section
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Semester
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Teacher
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Room
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {classOfferings.data.map((offering) => (
                                        <tr
                                            key={offering.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {offering.subject.code} —{' '}
                                                {offering.subject.title}
                                            </td>
                                            <td className="px-4 py-2">
                                                {offering.section.code}
                                            </td>
                                            <td className="px-4 py-2">
                                                {offering.semester.name} (
                                                {
                                                    offering.semester
                                                        .school_year_name
                                                }
                                                )
                                            </td>
                                            <td className="px-4 py-2">
                                                {offering.teacher?.full_name ??
                                                    '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {offering.room ?? '—'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(offering)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={classOfferings} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Class Offerings',
            href: index(),
        },
    ],
};
