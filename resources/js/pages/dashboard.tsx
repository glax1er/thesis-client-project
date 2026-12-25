import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import Heading from '@/components/heading';
import { adminNavGroups } from '@/lib/admin-navigation';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

const groupHelp: Record<string, string> = {
    People: 'Students, teachers and guardians, and their accounts.',
    'School Setup': 'School years, semesters, sections and subjects.',
    Classes: 'Class offerings, enrollments and term approvals.',
    'Grading Rules': 'Schemes, weights, grade scale and interventions.',
    Notifications: 'Message wording and the delivery log.',
    'Audit Log': 'Who changed what, and when.',
};

export default function Dashboard() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isAdmin = auth.user.role === 'admin';

    return (
        <>
            <Head title="Dashboard" />

            <div className="page">
                <Heading
                    title={`Welcome, ${auth.user.name}`}
                    description={
                        isAdmin
                            ? 'Choose what you want to manage.'
                            : 'Use the menu to get started.'
                    }
                />

                {isAdmin && (
                    <ul className="max-w-3xl divide-y overflow-hidden rounded-xl border bg-card">
                        {adminNavGroups.map((group) => (
                            <li key={group.title}>
                                <Link
                                    href={group.href}
                                    className="flex items-center justify-between gap-4 px-5 py-4 transition-colors outline-none hover:bg-accent focus-visible:bg-accent"
                                >
                                    <span>
                                        <span className="block font-medium">
                                            {group.title}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {groupHelp[group.title]}
                                        </span>
                                    </span>
                                    <ChevronRight
                                        aria-hidden="true"
                                        className="size-4 shrink-0 text-muted-foreground"
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
