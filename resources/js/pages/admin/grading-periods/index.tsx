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

            <div className="page">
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
                    <p className="empty-state">
                        {filters.search
                            ? `No grading periods match “${filters.search}”.`
                            : 'No grading periods yet. Create the first one to get started.'}
                    </p>
                ) : (
                    <>
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Period</th>
                                        <th>Scheme</th>
                                        <th>Parent</th>
                                        <th>Sequence</th>
                                        <th>Final weight</th>
                                        <th>
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {gradingPeriods.data.map((period) => (
                                        <tr key={period.id}>
                                            <td
                                                style={{
                                                    paddingLeft: `${1 + period.depth * 1.5}rem`,
                                                }}
                                            >
                                                {period.depth > 0 ? '↳ ' : ''}
                                                {period.name}
                                            </td>
                                            <td>{period.scheme_name}</td>
                                            <td>
                                                {period.parent_name ?? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td>{period.sequence}</td>
                                            <td>
                                                {period.final_weight ?? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="text-right">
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
