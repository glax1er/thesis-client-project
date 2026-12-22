import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PortalTermGrades from '@/components/portal-term-grades';
import type { PortalClass } from '@/types/portal';

type StudentHomeProps = {
    student: {
        student_no: string;
        name: string;
    };
    classes: PortalClass[];
};

export default function StudentHome({ student, classes }: StudentHomeProps) {
    return (
        <>
            <Head title="My grades" />
            <div className="space-y-6 p-4">
                <Heading
                    title="My grades"
                    description={`${student.name} · ${student.student_no}`}
                />
                <p className="text-sm text-muted-foreground">
                    This demo shows term grades after admin approval.
                </p>
                <PortalTermGrades classes={classes} />
            </div>
        </>
    );
}
