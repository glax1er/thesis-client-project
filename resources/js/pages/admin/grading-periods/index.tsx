import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import ListSearch from '@/components/list-search';
import PaginationLinks from '@/components/pagination-links';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/grading-periods';
import type { GradingPeriodSummary } from '@/types/grading';
import type { Paginated } from '@/types/pagination';

type PageProps = {
    gradingPeriods: Paginated<GradingPeriodSummary>;
    filters: { search: string | null };
};

export default function Index({ gradingPeriods, filters }: PageProps) {
    return (
        <>
            <Head title="Grading Periods" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Grading Periods"
                        description="Periods inside each grading scheme. A period can sit under a parent period (e.g. Prelims under a semester)."
                    />
                    <Button asChild>
                        <Link href={create()}>New grading period</Link>
                    </Button>
                </div>

                <ListSearch
                    action={index().url}
                    search={filters.search}
                    placeholder="Search by period, parent or scheme…"
                />

                {gradingPeriods.total === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filters.search
                            ? `No grading periods match “${filters.search}”.`
                            : 'No grading periods yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            Period
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Scheme
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Parent
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Sequence
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            Final weight
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {gradingPeriods.data.map((period) => (
                                        <tr
                                            key={period.id}
                                            className="border-t"
                                        >
                                            <td
                                                className="px-4 py-2"
                                                style={{
                                                    paddingLeft: `${1 + period.depth * 1.5}rem`,
                                                }}
                                            >
                                                {period.depth > 0 ? '↳ ' : ''}
                                                {period.name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {period.scheme_name}
                                            </td>
                                            <td className="px-4 py-2">
                                                {period.parent_name ?? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2">
                                                {period.sequence}
                                            </td>
                                            <td className="px-4 py-2">
                                                {period.final_weight ?? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-2 text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={edit(period)}>
                                                        Edit
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <PaginationLinks paginated={gradingPeriods} />
                    </>
                )}
            </div>
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: 'Grading Periods',
            href: index(),
        },
    ],
};
