import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PortalTermGrades from '@/components/portal-term-grades';
import type { PortalStudent } from '@/types/portal';

type GuardianHomeProps = {
    students: PortalStudent[];
};

export default function GuardianHome({ students }: GuardianHomeProps) {
    return (
        <>
            <Head title="Linked students" />
            <div className="space-y-6 p-4">
                <Heading
                    title="Linked students"
                    description="Approved term grades for students linked to your account."
                />
                {students.length === 0 ? (
                    <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                        No students are linked to this account.
                    </div>
                ) : (
                    <div className="space-y-8">
                        {students.map((student) => (
                            <section key={student.id} className="space-y-3">
                                <div>
                                    <h2 className="text-lg font-semibold">
                                        {student.name}
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {student.student_no}
                                    </p>
                                </div>
                                <PortalTermGrades classes={student.classes} />
                            </section>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
