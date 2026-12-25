import { Head } from '@inertiajs/react';
import '../../../css/teacher-class-summary.css';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type ClassSummaryProps = {
    header: { subject: string; section: string; semester: string };
    terms: { id: number; name: string }[];
    students: {
        enrollment_id: number;
        student_no: string;
        name: string;
        term_grades: (string | null)[];
        final_grade: number | null;
        is_provisional: boolean;
    }[];
};

export default function ClassSummary({
    header,
    terms,
    students,
}: ClassSummaryProps) {
    return (
        <>
            <Head title={`${header.subject} · Final grade summary`} />
            <div className="page">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title={`${header.subject} · Final grade summary`}
                        description={`${header.section} · ${header.semester}`}
                    />
                    <Button
                        className="teacher-class-summary-print-hide"
                        variant="outline"
                        onClick={() => window.print()}
                    >
                        Print
                    </Button>
                </div>
                <p className="text-sm text-muted-foreground">
                    Final grades average the posted term grades and round to the
                    nearest whole number. A provisional average uses the terms
                    posted so far.
                </p>
                <div className="table-wrap">
                    <table className="teacher-class-summary-table data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                {terms.map((term) => (
                                    <th key={term.id}>{term.name}</th>
                                ))}
                                <th>Final grade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {students.map((student) => (
                                <tr key={student.enrollment_id}>
                                    <td>
                                        {student.student_no} · {student.name}
                                    </td>
                                    {terms.map((term, index) => (
                                        <td key={term.id}>
                                            {student.term_grades[index] ?? '—'}
                                        </td>
                                    ))}
                                    <td>{student.final_grade ?? '—'}</td>
                                    <td>
                                        {student.is_provisional ? (
                                            <Badge
                                                variant="outline"
                                                className="border-dashed text-muted-foreground"
                                            >
                                                Provisional
                                            </Badge>
                                        ) : (
                                            <Badge variant="secondary">
                                                Final
                                            </Badge>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

ClassSummary.layout = {
    breadcrumbs: [{ title: 'Final grade summary', href: '#' }],
};
