import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/guardians';
import type { GuardianSummary } from '@/types/guardian';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    guardians: Paginated<GuardianSummary>;
    filters: { search: string | null };
};

export default function Index({ guardians, filters }: PageProps) {
    return (
        <>
            <Head title="Guardians" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Guardians"
                        description="Parent/guardian accounts and profiles. Deactivate instead of deleting to keep history intact."
                    />
                    <Button asChild>
                        <Link href={create()}>New guardian</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by name or username…"
                />

                {guardians.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No guardians match “${filters.search}”.`
                            : 'No guardians yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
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
                                            Linked students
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
                                    {guardians.data.map((guardian) => (
                                        <tr
                                            key={guardian.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {guardian.full_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {guardian.user.username}
                                            </td>
                                            <td className="px-4 py-2">
                                                {guardian.contact_no ?? '—'}
                                            </td>
                                            <td className="px-4 py-2">
                                                {guardian.students_count}
                                            </td>
                                            <td className="px-4 py-2">
                                                {guardian.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(guardian)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={guardians} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Guardians',
            href: index(),
        },
    ],
};
