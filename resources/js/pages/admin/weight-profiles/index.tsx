import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/weight-profiles';
import type { WeightProfileSummary } from '@/types/grading';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    weightProfiles: Paginated<WeightProfileSummary>;
    filters: { search: string | null };
};

export default function Index({ weightProfiles, filters }: PageProps) {
    return (
        <>
            <Head title="Weight Profiles" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Weight Profiles"
                        description="How much each grade component counts, per grading scheme. A profile's weights always total 100."
                    />
                    <Button asChild>
                        <Link href={create()}>New weight profile</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by name or scheme…"
                />

                {weightProfiles.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No weight profiles match “${filters.search}”.`
                            : 'No weight profiles yet. Create the first one to get started.'}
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
                                            Scheme
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Components
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {weightProfiles.data.map((profile) => (
                                        <tr
                                            key={profile.id}
                                            className="border-t"
                                        >
                                            <td className="px-4 py-2">
                                                {profile.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {profile.scheme_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {profile.items_count}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(profile)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={weightProfiles} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Weight Profiles',
            href: index(),
        },
    ],
};
