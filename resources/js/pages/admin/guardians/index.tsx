import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import StatusBadge from '@/components/status-badge';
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

            <div className="page">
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
                    <p className="empty-state">
                        {filters.search
                            ? `No guardians match “${filters.search}”.`
                            : 'No guardians yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Contact</th>
                                        <th>Linked students</th>
                                        <th>Status</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {guardians.data.map((guardian) => (
                                        <tr key={guardian.id}>
                                            <td>{guardian.full_name}</td>
                                            <td>{guardian.user.username}</td>
                                            <td>
                                                {guardian.contact_no ?? '—'}
                                            </td>
                                            <td>{guardian.students_count}</td>
                                            <td>
                                                <StatusBadge
                                                    active={guardian.is_active}
                                                />
                                            </td>
                                            <td className="text-right">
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
