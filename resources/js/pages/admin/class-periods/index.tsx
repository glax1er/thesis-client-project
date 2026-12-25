import { Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';

type SubmittedPeriod = {
    id: number;
    status: 'submitted';
    submitted_at: string | null;
    subject: string;
    section: string;
    semester: string;
    term: string;
    approve_url: string;
};

export default function ClassPeriods({
    periods,
}: {
    periods: SubmittedPeriod[];
}) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title="Term Approvals" />
            <div className="page">
                <Heading
                    title="Term Approvals"
                    description="Review submitted class terms and approve them to freeze their grades."
                />
                {periods.length === 0 ? (
                    <p className="empty-state">
                        No submitted terms are waiting for approval.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Section</th>
                                    <th>Semester</th>
                                    <th>Term</th>
                                    <th>Submitted</th>
                                    <th />
                                </tr>
                            </thead>
                            <tbody>
                                {periods.map((period) => (
                                    <tr key={period.id}>
                                        <td>{period.subject}</td>
                                        <td>{period.section}</td>
                                        <td>{period.semester}</td>
                                        <td>{period.term}</td>
                                        <td>{period.submitted_at ?? '—'}</td>
                                        <td className="text-right">
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    router.patch(
                                                        period.approve_url,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Approve
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {Object.values(errors ?? {}).map((error) => (
                    <p key={error} className="text-sm text-destructive">
                        {error}
                    </p>
                ))}
            </div>
        </>
    );
}

ClassPeriods.layout = {
    breadcrumbs: [{ title: 'Term Approvals', href: '/admin/class-periods' }],
};
