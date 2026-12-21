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

export default function ClassPeriods({ periods }: { periods: SubmittedPeriod[] }) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return <>
        <Head title="Term Approvals" />
        <div className="space-y-6 p-4">
            <Heading title="Term Approvals" description="Review submitted class terms and approve them to freeze their grades." />
            {periods.length === 0 ? <p className="text-sm text-muted-foreground">No submitted terms are waiting for approval.</p> : <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-left text-sm">
                    <thead className="bg-muted/50"><tr><th className="px-4 py-2 font-medium">Subject</th><th className="px-4 py-2 font-medium">Section</th><th className="px-4 py-2 font-medium">Semester</th><th className="px-4 py-2 font-medium">Term</th><th className="px-4 py-2 font-medium">Submitted</th><th className="px-4 py-2" /></tr></thead>
                    <tbody>{periods.map((period) => <tr key={period.id} className="border-t"><td className="px-4 py-2">{period.subject}</td><td className="px-4 py-2">{period.section}</td><td className="px-4 py-2">{period.semester}</td><td className="px-4 py-2">{period.term}</td><td className="px-4 py-2">{period.submitted_at ?? '—'}</td><td className="px-4 py-2 text-right"><Button size="sm" onClick={() => router.patch(period.approve_url, {}, { preserveScroll: true })}>Approve</Button></td></tr>)}</tbody>
                </table>
            </div>}
            {Object.values(errors ?? {}).map((error) => <p key={error} className="text-sm text-destructive">{error}</p>)}
        </div>
    </>;
}

ClassPeriods.layout = { breadcrumbs: [{ title: 'Term Approvals', href: '/admin/class-periods' }] };
